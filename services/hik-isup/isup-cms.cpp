// Hikvision ISUP 5.0 CMS registration + alarm server (official Hikvision ISUP SDK for Linux64).
// - CMS listen (TCP/UDP 7660): accepts device registration, sends the ISUP 5.0
//   encryption key and stores the device session key.
// - Alarm listen (TCP 7663, MQTT): receives ISAPI access events and pushes
//   them to the school system's attendance agent endpoint.

#include "HCISUPCMS.h"
#include "HCISUPAlarm.h"

#include <cstdio>
#include <cstdlib>
#include <cstring>
#include <cstdarg>
#include <csignal>
#include <ctime>
#include <unistd.h>
#include <sys/stat.h>
#include <string>
#include <map>
#include <vector>
#include <deque>
#include <fstream>
#include <sstream>
#include <mutex>
#include <condition_variable>
#include <thread>
#include <algorithm>
#include <cctype>

static volatile sig_atomic_t g_stop = 0;

static std::string g_listen_ip = "0.0.0.0";
static int g_listen_port = 7660;
static std::string g_public_ip = "204.12.233.110";
static std::string g_isup_key;
static int g_alarm_tcp_port = 7663;
static int g_alarm_udp_port = 7662;
static int g_pic_port = 6011;

// School system attendance push (POST {sms_agent_url}/api/hikvision/events)
static std::string g_sms_agent_url;
static std::string g_sms_agent_key;
static int g_sms_branch_id = 1;
static std::string g_sms_device_key;
static long g_tz_offset_sec = 6 * 3600; // Asia/Dhaka (UTC+6)
static std::string g_runtime_dir = "/run/hik-isup";

static LONG g_alarm_handle = -1;

static void on_signal(int) { g_stop = 1; }

static void logmsg(const char *fmt, ...) {
    char ts[32];
    time_t now = time(NULL);
    struct tm tmv;
    localtime_r(&now, &tmv);
    strftime(ts, sizeof(ts), "%Y-%m-%d %H:%M:%S", &tmv);
    char line[4096];
    va_list ap;
    va_start(ap, fmt);
    vsnprintf(line, sizeof(line), fmt, ap);
    va_end(ap);
    printf("%s %s\n", ts, line);
    fflush(stdout);
}

static std::string trim_copy(const std::string &s) {
    size_t a = 0, b = s.size();
    while (a < b && (s[a] == ' ' || s[a] == '\t' || s[a] == '\r' || s[a] == '\n')) a++;
    while (b > a && (s[b - 1] == ' ' || s[b - 1] == '\t' || s[b - 1] == '\r' || s[b - 1] == '\n')) b--;
    return s.substr(a, b - a);
}

static std::string trim(const std::string &s) { return trim_copy(s); }

static std::string field_str(const BYTE *p, size_t maxlen) {
    size_t n = 0;
    while (n < maxlen && p[n] != 0) n++;
    while (n > 0 && (p[n - 1] == ' ' || p[n - 1] == '\t' || p[n - 1] == '\r' || p[n - 1] == '\n')) n--;
    return std::string(reinterpret_cast<const char *>(p), n);
}

static void set_ip(NET_EHOME_IPADDRESS &addr, const std::string &ip, int port) {
    memset(&addr, 0, sizeof(addr));
    strncpy(addr.szIP, ip.c_str(), sizeof(addr.szIP) - 1);
    addr.wPort = static_cast<WORD>(port);
}

// ---------------------------------------------------------------------------
// Minimal JSON reader (enough for ISAPI event payloads).
// ---------------------------------------------------------------------------

struct JVal {
    enum Type { J_NUL, J_BOOL, J_NUM, J_STR, J_ARR, J_OBJ } type = J_NUL;
    std::string str;
    std::vector<JVal> arr;
    std::map<std::string, JVal> obj;

    const JVal *get(const char *k) const {
        if (type != J_OBJ) return nullptr;
        auto it = obj.find(k);
        return it == obj.end() ? nullptr : &it->second;
    }
    std::string text() const {
        if (type == J_STR || type == J_NUM) return str;
        if (type == J_BOOL) return str == "1" ? "true" : "false";
        return "";
    }
};

static void append_utf8(std::string &out, unsigned cp) {
    if (cp < 0x80) {
        out += static_cast<char>(cp);
    } else if (cp < 0x800) {
        out += static_cast<char>(0xC0 | (cp >> 6));
        out += static_cast<char>(0x80 | (cp & 0x3F));
    } else if (cp < 0x10000) {
        out += static_cast<char>(0xE0 | (cp >> 12));
        out += static_cast<char>(0x80 | ((cp >> 6) & 0x3F));
        out += static_cast<char>(0x80 | (cp & 0x3F));
    } else {
        out += static_cast<char>(0xF0 | (cp >> 18));
        out += static_cast<char>(0x80 | ((cp >> 12) & 0x3F));
        out += static_cast<char>(0x80 | ((cp >> 6) & 0x3F));
        out += static_cast<char>(0x80 | (cp & 0x3F));
    }
}

class JParser {
public:
    explicit JParser(const std::string &s) : s_(s) {}

    bool root(JVal &out) { return value(out, 0); }

private:
    const std::string &s_;
    size_t i_ = 0;

    void skip() { while (i_ < s_.size() && std::isspace(static_cast<unsigned char>(s_[i_]))) i_++; }
    char peek() const { return i_ < s_.size() ? s_[i_] : '\0'; }

    bool hex4(unsigned &out) {
        if (i_ + 4 > s_.size()) return false;
        out = 0;
        for (int k = 0; k < 4; k++) {
            char c = s_[i_++];
            out <<= 4;
            if (c >= '0' && c <= '9') out |= (unsigned)(c - '0');
            else if (c >= 'a' && c <= 'f') out |= (unsigned)(c - 'a' + 10);
            else if (c >= 'A' && c <= 'F') out |= (unsigned)(c - 'A' + 10);
            else return false;
        }
        return true;
    }

    bool string(std::string &out) {
        if (peek() != '"') return false;
        i_++;
        out.clear();
        while (i_ < s_.size()) {
            char c = s_[i_++];
            if (c == '"') return true;
            if (c != '\\') { out += c; continue; }
            if (i_ >= s_.size()) return false;
            char e = s_[i_++];
            switch (e) {
            case '"': out += '"'; break;
            case '\\': out += '\\'; break;
            case '/': out += '/'; break;
            case 'b': out += '\b'; break;
            case 'f': out += '\f'; break;
            case 'n': out += '\n'; break;
            case 'r': out += '\r'; break;
            case 't': out += '\t'; break;
            case 'u': {
                unsigned cp = 0;
                if (!hex4(cp)) return false;
                if (cp >= 0xD800 && cp <= 0xDBFF && i_ + 2 <= s_.size() && s_[i_] == '\\' && s_[i_ + 1] == 'u') {
                    i_ += 2;
                    unsigned low = 0;
                    if (!hex4(low)) return false;
                    cp = 0x10000 + ((cp - 0xD800) << 10) + (low - 0xDC00);
                }
                append_utf8(out, cp);
                break;
            }
            default: out += e; break;
            }
        }
        return false;
    }

    bool value(JVal &out, int depth) {
        if (depth > 40) return false;
        skip();
        if (i_ >= s_.size()) return false;
        char c = s_[i_];
        if (c == '{') {
            i_++;
            out.type = JVal::J_OBJ;
            skip();
            if (peek() == '}') { i_++; return true; }
            while (true) {
                skip();
                std::string key;
                if (!string(key)) return false;
                skip();
                if (peek() != ':') return false;
                i_++;
                JVal v;
                if (!value(v, depth + 1)) return false;
                out.obj[key] = std::move(v);
                skip();
                if (peek() == ',') { i_++; continue; }
                if (peek() == '}') { i_++; return true; }
                return false;
            }
        }
        if (c == '[') {
            i_++;
            out.type = JVal::J_ARR;
            skip();
            if (peek() == ']') { i_++; return true; }
            while (true) {
                JVal v;
                if (!value(v, depth + 1)) return false;
                out.arr.push_back(std::move(v));
                skip();
                if (peek() == ',') { i_++; continue; }
                if (peek() == ']') { i_++; return true; }
                return false;
            }
        }
        if (c == '"') {
            out.type = JVal::J_STR;
            return string(out.str);
        }
        if (c == 't' && s_.compare(i_, 4, "true") == 0) { i_ += 4; out.type = JVal::J_BOOL; out.str = "1"; return true; }
        if (c == 'f' && s_.compare(i_, 5, "false") == 0) { i_ += 5; out.type = JVal::J_BOOL; out.str = "0"; return true; }
        if (c == 'n' && s_.compare(i_, 4, "null") == 0) { i_ += 4; out.type = JVal::J_NUL; return true; }
        if (c == '-' || std::isdigit(static_cast<unsigned char>(c))) {
            size_t a = i_;
            while (i_ < s_.size() && (std::isdigit(static_cast<unsigned char>(s_[i_])) || s_[i_] == '-' || s_[i_] == '+' ||
                                      s_[i_] == '.' || s_[i_] == 'e' || s_[i_] == 'E')) i_++;
            out.type = JVal::J_NUM;
            out.str = s_.substr(a, i_ - a);
            return !out.str.empty();
        }
        return false;
    }
};

static const JVal *find_key(const JVal &v, const char *key, int depth = 0) {
    if (depth > 12) return nullptr;
    if (v.type == JVal::J_OBJ) {
        auto it = v.obj.find(key);
        if (it != v.obj.end()) return &it->second;
        for (const auto &kv : v.obj) {
            const JVal *r = find_key(kv.second, key, depth + 1);
            if (r) return r;
        }
    } else if (v.type == JVal::J_ARR) {
        for (const auto &e : v.arr) {
            const JVal *r = find_key(e, key, depth + 1);
            if (r) return r;
        }
    }
    return nullptr;
}

// ---------------------------------------------------------------------------
// Access event parsing.
// ---------------------------------------------------------------------------

struct AlarmEvent {
    std::string employee_no;
    std::string name;
    std::string raw_status;
    std::string direction;
    std::string time_raw;
    std::string event_type;
    bool parsed = false;
};

static std::string normalize_token(const std::string &s) {
    std::string out;
    for (char c : s) {
        if (c == ' ' || c == '_' || c == '-') continue;
        out += static_cast<char>(std::tolower(static_cast<unsigned char>(c)));
    }
    return out;
}

static std::string direction_from(const std::string &status, const std::string &label, int minor) {
    for (const std::string *raw : {&status, &label}) {
        std::string v = normalize_token(*raw);
        if (v.empty()) continue;
        if (v.rfind("checkin", 0) == 0 || v == "in") return "check_in";
        if (v.rfind("checkout", 0) == 0 || v == "out") return "check_out";
    }
    if (minor == 75) return "check_in";
    if (minor == 76) return "check_out";
    return "";
}

static std::string xml_tag(const std::string &xml, const char *tag) {
    std::string open = std::string("<") + tag + ">";
    size_t a = xml.find(open);
    if (a != std::string::npos) {
        a += open.size();
    } else {
        a = xml.find(std::string("<") + tag);
        if (a == std::string::npos) return "";
        size_t gt = xml.find('>', a);
        if (gt == std::string::npos) return "";
        a = gt + 1;
    }
    size_t b = xml.find(std::string("</") + tag + ">", a);
    if (b == std::string::npos) return "";
    return trim_copy(xml.substr(a, b - a));
}

static const JVal *json_text(const JVal *v) {
    if (!v) return nullptr;
    if (v->type == JVal::J_STR || v->type == JVal::J_NUM) return v;
    if (v->type == JVal::J_ARR && !v->arr.empty()) return json_text(&v->arr[0]);
    return nullptr;
}

static AlarmEvent parse_event_payload(const std::string &payload) {
    AlarmEvent ev;
    size_t p = 0;
    while (p < payload.size() && std::isspace(static_cast<unsigned char>(payload[p]))) p++;
    if (p < payload.size() && (payload[p] == '{' || payload[p] == '[')) {
        JVal root;
        JParser parser(payload);
        if (!parser.root(root)) return ev;
        const JVal *acs = find_key(root, "AccessControllerEvent");
        const JVal *src = acs ? acs : &root;
        if (src->type == JVal::J_ARR && !src->arr.empty()) src = &src->arr[0];
        if (src->type != JVal::J_OBJ) src = &root;

        const JVal *emp = json_text(src->get("employeeNoString"));
        if (!emp) emp = json_text(src->get("employeeNo"));
        if (emp) ev.employee_no = trim_copy(emp->text());
        if (const JVal *n = json_text(src->get("name"))) ev.name = trim_copy(n->text());
        if (const JVal *st = json_text(src->get("attendanceStatus"))) ev.raw_status = trim_copy(st->text());
        std::string label;
        if (const JVal *lb = json_text(src->get("label"))) label = trim_copy(lb->text());
        int minor = -1;
        const JVal *mi = src->get("minor");
        if (!mi) mi = src->get("subEventType");
        if (mi && mi->type == JVal::J_NUM) minor = atoi(mi->str.c_str());
        ev.direction = direction_from(ev.raw_status, label, minor);

        if (const JVal *dt = json_text(find_key(root, "dateTime"))) ev.time_raw = trim_copy(dt->text());
        if (ev.time_raw.empty()) {
            if (const JVal *dt = json_text(find_key(root, "time"))) ev.time_raw = trim_copy(dt->text());
        }
        if (const JVal *et = json_text(find_key(root, "eventType"))) ev.event_type = trim_copy(et->text());
        ev.parsed = true;
        return ev;
    }

    // XML payload (EventNotificationAlert or AcsEvent)
    if (p < payload.size() && payload[p] == '<') {
        ev.employee_no = xml_tag(payload, "employeeNoString");
        if (ev.employee_no.empty()) ev.employee_no = xml_tag(payload, "employeeNo");
        ev.name = xml_tag(payload, "name");
        ev.raw_status = xml_tag(payload, "attendanceStatus");
        std::string label = xml_tag(payload, "label");
        int minor = -1;
        std::string minor_s = xml_tag(payload, "subEventType");
        if (minor_s.empty()) minor_s = xml_tag(payload, "minor");
        if (!minor_s.empty()) minor = atoi(minor_s.c_str());
        ev.direction = direction_from(ev.raw_status, label, minor);
        ev.time_raw = xml_tag(payload, "dateTime");
        if (ev.time_raw.empty()) ev.time_raw = xml_tag(payload, "time");
        ev.event_type = xml_tag(payload, "eventType");
        ev.parsed = true;
        if (ev.employee_no.empty() && ev.event_type.empty() && ev.time_raw.empty()) {
            ev.parsed = false; // not an event document
        }
    }
    return ev;
}

// Convert an event timestamp to "YYYY-MM-DD HH:MM:SS" in the app timezone (Asia/Dhaka).
static std::string to_local_time(const std::string &raw_in) {
    std::string raw = trim_copy(raw_in);
    if (raw.empty()) return "";
    int Y = 0, M = 0, D = 0, h = 0, mi = 0, s = 0;
    char sep = 0;
    if (sscanf(raw.c_str(), "%4d-%2d-%2d%c%2d:%2d:%2d", &Y, &M, &D, &sep, &h, &mi, &s) != 7) return "";
    if (sep != 'T' && sep != 't' && sep != ' ') return "";
    if (Y < 2000 || Y > 2100 || M < 1 || M > 12 || D < 1 || D > 31 || h > 23 || mi > 59 || s > 60) return "";
    size_t tpos = raw.find(sep);
    if (tpos == std::string::npos) return "";
    size_t z = raw.find_first_of("+-Zz", tpos + 1);
    if (z == std::string::npos) {
        char buf[32];
        snprintf(buf, sizeof(buf), "%04d-%02d-%02d %02d:%02d:%02d", Y, M, D, h, mi, s > 59 ? 59 : s);
        return buf;
    }
    int off = 0;
    if (raw[z] == '+' || raw[z] == '-') {
        int oh = 0, om = 0;
        if (sscanf(raw.c_str() + z + 1, "%2d:%2d", &oh, &om) >= 1) {
            off = (raw[z] == '+' ? 1 : -1) * (oh * 3600 + om * 60);
        }
    }
    struct tm tmv;
    memset(&tmv, 0, sizeof(tmv));
    tmv.tm_year = Y - 1900;
    tmv.tm_mon = M - 1;
    tmv.tm_mday = D;
    tmv.tm_hour = h;
    tmv.tm_min = mi;
    tmv.tm_sec = s > 59 ? 59 : s;
    time_t epoch = timegm(&tmv) - off + g_tz_offset_sec;
    struct tm out;
    gmtime_r(&epoch, &out);
    char buf[32];
    strftime(buf, sizeof(buf), "%Y-%m-%d %H:%M:%S", &out);
    return buf;
}

static std::string json_escape(const std::string &s) {
    std::string o;
    o.reserve(s.size() + 8);
    for (unsigned char c : s) {
        switch (c) {
        case '"': o += "\\\""; break;
        case '\\': o += "\\\\"; break;
        case '\n': o += "\\n"; break;
        case '\r': o += "\\r"; break;
        case '\t': o += "\\t"; break;
        default:
            if (c < 0x20) {
                char b[8];
                snprintf(b, sizeof(b), "\\u%04x", c);
                o += b;
            } else {
                o += static_cast<char>(c);
            }
        }
    }
    return o;
}

static std::string preview(const std::string &s, size_t maxlen = 300) {
    std::string out;
    for (size_t i = 0; i < s.size() && i < maxlen; i++) {
        unsigned char c = static_cast<unsigned char>(s[i]);
        out += (c == '\n' || c == '\r' || c == '\t') ? ' ' : static_cast<char>(c);
    }
    return out;
}

// ---------------------------------------------------------------------------
// Attendance push queue + worker.
// ---------------------------------------------------------------------------

static std::mutex g_q_mutex;
static std::condition_variable g_q_cv;
static std::deque<std::string> g_q;
static bool g_q_stop = false;
static const size_t MAX_QUEUE = 5000;

static void enqueue_event(const std::string &item) {
    bool dropped = false;
    {
        std::lock_guard<std::mutex> lk(g_q_mutex);
        if (g_q.size() >= MAX_QUEUE) {
            g_q.pop_front();
            dropped = true;
        }
        g_q.push_back(item);
    }
    if (dropped) logmsg("SMS queue full: oldest event dropped");
    g_q_cv.notify_one();
}

static bool post_batch(const std::string &body, std::string &detail, int &http_code) {
    http_code = 0;
    std::string body_path = g_runtime_dir + "/sms-body.json";
    std::string resp_path = g_runtime_dir + "/sms-resp.json";
    std::string cfg_path = g_runtime_dir + "/sms-curl.conf";
    {
        std::ofstream f(body_path, std::ios::binary | std::ios::trunc);
        if (!f) { detail = "cannot write request body"; return false; }
        f.write(body.data(), static_cast<std::streamsize>(body.size()));
        if (!f) { detail = "cannot write request body"; return false; }
    }
    chmod(body_path.c_str(), 0600);
    unlink(resp_path.c_str());

    std::string cmd = "curl -sS -m 25 -o '" + resp_path + "' -w '%{http_code}' -K '" + cfg_path + "' 2>&1";
    FILE *pipe = popen(cmd.c_str(), "r");
    if (!pipe) { detail = "cannot run curl"; return false; }
    char buf[512];
    std::string out;
    while (fgets(buf, sizeof(buf), pipe)) out += buf;
    int rc = pclose(pipe);
    out = trim_copy(out);
    http_code = atoi(out.c_str());

    std::string resp;
    {
        std::ifstream f(resp_path, std::ios::binary);
        std::stringstream ss;
        ss << f.rdbuf();
        resp = ss.str();
    }
    resp = trim_copy(resp);
    if (rc != 0 || http_code < 200 || http_code >= 300) {
        detail = "http=" + std::to_string(http_code) + " " + preview(resp.empty() ? out : resp, 200);
        return false;
    }
    detail = preview(resp, 300);
    return resp.find("\"ok\":true") != std::string::npos;
}

static void sms_worker() {
    while (true) {
        std::vector<std::string> batch;
        {
            std::unique_lock<std::mutex> lk(g_q_mutex);
            g_q_cv.wait(lk, [] { return g_q_stop || !g_q.empty(); });
            if (g_q.empty() && g_q_stop) break;
            while (!g_q.empty() && batch.size() < 100) {
                batch.push_back(g_q.front());
                g_q.pop_front();
            }
        }
        if (g_sms_agent_url.empty() || g_sms_agent_key.empty()) {
            logmsg("SMS push skipped: sms_agent_url/sms_agent_key not set (%zu event(s) dropped)", batch.size());
            continue;
        }
        std::string body = "{\"device_key\":\"" + json_escape(g_sms_device_key) + "\",\"branch_id\":" +
                           std::to_string(g_sms_branch_id) + ",\"events\":[";
        for (size_t i = 0; i < batch.size(); i++) {
            if (i) body += ",";
            body += batch[i];
        }
        body += "]}";

        std::string detail;
        int code = 0;
        bool ok = post_batch(body, detail, code);
        if (ok) {
            logmsg("SMS sync OK: pushed %zu event(s): %s", batch.size(), detail.c_str());
        } else {
            logmsg("SMS sync FAILED (%s): will retry %zu event(s)", detail.c_str(), batch.size());
            {
                std::lock_guard<std::mutex> lk(g_q_mutex);
                for (auto it = batch.rbegin(); it != batch.rend(); ++it) {
                    if (g_q.size() >= MAX_QUEUE) break;
                    g_q.push_front(*it);
                }
            }
            std::unique_lock<std::mutex> lk(g_q_mutex);
            g_q_cv.wait_for(lk, std::chrono::seconds(10), [] { return g_q_stop; });
        }
    }
}

// ---------------------------------------------------------------------------
// SDK callbacks.
// ---------------------------------------------------------------------------

static BOOL CALLBACK on_alarm(LONG iHandle, NET_EHOME_ALARM_MSG *msg, void *pUser) {
    (void)iHandle;
    (void)pUser;
    if (!msg) return TRUE;

    std::string payload;
    if (msg->pXmlBuf && msg->dwXmlBufLen > 0) {
        payload.assign(reinterpret_cast<const char *>(msg->pXmlBuf), msg->dwXmlBufLen);
    } else if (msg->dwAlarmType == EHOME_ISAPI_ALARM && msg->pAlarmInfo &&
               msg->dwAlarmInfoLen >= sizeof(NET_EHOME_ALARM_ISAPI_INFO)) {
        const NET_EHOME_ALARM_ISAPI_INFO *info = static_cast<const NET_EHOME_ALARM_ISAPI_INFO *>(msg->pAlarmInfo);
        if (info->pAlarmData && info->dwAlarmDataLen > 0) {
            payload.assign(info->pAlarmData, info->dwAlarmDataLen);
        }
    } else if (msg->pAlarmInfo && msg->dwAlarmInfoLen > 0 && msg->dwAlarmType == EHOME_ALARM_ACS) {
        payload.assign(reinterpret_cast<const char *>(msg->pAlarmInfo), msg->dwAlarmInfoLen);
    }
    while (!payload.empty() && payload.back() == '\0') payload.pop_back();

    std::string serial = field_str(reinterpret_cast<const BYTE *>(msg->sSerialNumber), sizeof(msg->sSerialNumber));
    if (payload.empty()) {
        logmsg("ALARM type=%u serial=%s: empty payload (info_len=%u xml_len=%u url_len=%u)",
               (unsigned)msg->dwAlarmType, serial.c_str(), (unsigned)msg->dwAlarmInfoLen,
               (unsigned)msg->dwXmlBufLen, (unsigned)msg->dwHttpUrlLen);
        return TRUE;
    }

    AlarmEvent ev = parse_event_payload(payload);
    if (!ev.parsed) {
        logmsg("ALARM type=%u serial=%s: unparsed payload (%zu bytes): %s",
               (unsigned)msg->dwAlarmType, serial.c_str(), payload.size(), preview(payload).c_str());
        return TRUE;
    }
    if (ev.employee_no.empty()) {
        logmsg("ALARM type=%u serial=%s: eventType=%s without employee number, ignored: %s",
               (unsigned)msg->dwAlarmType, serial.c_str(), ev.event_type.c_str(), preview(payload).c_str());
        return TRUE;
    }

    std::string local_time = to_local_time(ev.time_raw);
    if (local_time.empty()) {
        time_t now = time(NULL) + g_tz_offset_sec;
        struct tm tmv;
        gmtime_r(&now, &tmv);
        char buf[32];
        strftime(buf, sizeof(buf), "%Y-%m-%d %H:%M:%S", &tmv);
        local_time = buf;
    }

    std::string item = "{\"employeeNo\":\"" + json_escape(ev.employee_no) +
                       "\",\"name\":\"" + json_escape(ev.name) +
                       "\",\"local_time\":\"" + json_escape(local_time) + "\",\"direction\":" +
                       (ev.direction.empty() ? std::string("null") : ("\"" + ev.direction + "\"")) +
                       ",\"raw_status\":\"" + json_escape(ev.raw_status) + "\"}";
    enqueue_event(item);
    logmsg("ALARM employee=%s name=%s time=%s(%s) direction=%s status=%s type=%u serial=%s -> queued for SMS",
           ev.employee_no.c_str(), ev.name.c_str(), local_time.c_str(), ev.time_raw.c_str(),
           ev.direction.empty() ? "-" : ev.direction.c_str(), ev.raw_status.empty() ? "-" : ev.raw_status.c_str(),
           (unsigned)msg->dwAlarmType, serial.c_str());
    return TRUE;
}

static BOOL CALLBACK on_register(LONG lUserID, DWORD dwDataType, void *pOutBuffer, DWORD dwOutLen,
                                 void *pInBuffer, DWORD dwInLen, void *pUser) {
    (void)dwOutLen;
    (void)pUser;
    switch (dwDataType) {
    case ENUM_DEV_ON: {
        NET_EHOME_DEV_REG_INFO_V12 *reg = static_cast<NET_EHOME_DEV_REG_INFO_V12 *>(pOutBuffer);
        std::string devid, fw, name, serial;
        if (reg) {
            devid = field_str(reg->struRegInfo.byDeviceID, MAX_DEVICE_ID_LEN);
            fw = field_str(reg->struRegInfo.byFirmwareVersion, sizeof(reg->struRegInfo.byFirmwareVersion));
            name = field_str(reg->sDevName, sizeof(reg->sDevName));
            serial = field_str(reg->struRegInfo.sDeviceSerial, sizeof(reg->struRegInfo.sDeviceSerial));
        }
        logmsg("DEV_ON user=%d device_id=%s serial=%s firmware=%s name=%s",
               (int)lUserID, devid.c_str(), serial.c_str(), fw.c_str(), name.c_str());

        // Tell the device where to send alarms and pictures.
        if (pInBuffer && dwInLen >= sizeof(NET_EHOME_SERVER_INFO_V50)) {
            NET_EHOME_SERVER_INFO_V50 *srv = static_cast<NET_EHOME_SERVER_INFO_V50 *>(pInBuffer);
            memset(srv, 0, sizeof(*srv));
            srv->dwSize = sizeof(*srv);
            srv->dwKeepAliveSec = 15;
            srv->dwTimeOutCount = 6;
            set_ip(srv->struTCPAlarmSever, g_public_ip, g_alarm_tcp_port);
            set_ip(srv->struUDPAlarmSever, g_public_ip, g_alarm_udp_port);
            srv->dwAlarmServerType = 2; // MQTT alarm channel (ISUP 5.0)
            set_ip(srv->struPictureSever, g_public_ip, g_pic_port);
            srv->dwPicServerType = 4;   // ISUP 5.0 picture server
            srv->dwClouldPoolId = 1;
            logmsg("DEV_ON sent server info: alarm tcp=%s:%d udp=%s:%d pic=%s:%d",
                   g_public_ip.c_str(), g_alarm_tcp_port, g_public_ip.c_str(), g_alarm_udp_port,
                   g_public_ip.c_str(), g_pic_port);
        } else {
            logmsg("DEV_ON warning: server info buffer missing or too small (dwInLen=%u)", (unsigned)dwInLen);
        }
        return TRUE;
    }
    case ENUM_DEV_AUTH: {
        logmsg("DEV_AUTH user=%d: sending ISUP 5.0 key (dwInLen=%u, dwOutLen=%u, key_len=%zu)",
               (int)lUserID, (unsigned)dwInLen, (unsigned)dwOutLen, g_isup_key.size());
        if (pInBuffer && !g_isup_key.empty()) {
            size_t n = g_isup_key.size();
            if (dwInLen > 0 && n > dwInLen - 1) {
                logmsg("DEV_AUTH warning: key cut to buffer size %u", (unsigned)dwInLen);
                n = dwInLen - 1;
            }
            if (dwInLen > 0) memset(pInBuffer, 0, dwInLen);
            memcpy(pInBuffer, g_isup_key.data(), n);
        } else {
            logmsg("DEV_AUTH warning: missing key or buffer");
        }
        return TRUE;
    }
    case ENUM_DEV_SESSIONKEY: {
        NET_EHOME_DEV_REG_INFO_V12 *reg = static_cast<NET_EHOME_DEV_REG_INFO_V12 *>(pOutBuffer);
        NET_EHOME_DEV_SESSIONKEY sk;
        memset(&sk, 0, sizeof(sk));
        if (reg) {
            memcpy(sk.sDeviceID, reg->struRegInfo.byDeviceID, sizeof(sk.sDeviceID));
            memcpy(sk.sSessionKey, reg->struRegInfo.bySessionKey, sizeof(sk.sSessionKey));
        }
        BOOL ok = NET_ECMS_SetDeviceSessionKey(&sk);
        BOOL ok_alarm = NET_EALARM_SetDeviceSessionKey(&sk);
        logmsg("DEV_SESSIONKEY user=%d device_id=%s set=%d alarm_set=%d err=%u",
               (int)lUserID, field_str(sk.sDeviceID, sizeof(sk.sDeviceID)).c_str(),
               (int)ok, (int)ok_alarm, (unsigned)NET_ECMS_GetLastError());
        return TRUE;
    }
    case ENUM_DEV_DAS_REQ: {
        char json[512];
        snprintf(json, sizeof(json),
                 "{\"Type\":\"DAS\",\"DasInfo\":{\"Address\":\"%s\",\"Domain\":\"\",\"ServerID\":\"\",\"Port\":%d,\"UdpPort\":%d}}",
                 g_public_ip.c_str(), g_listen_port, g_listen_port);
        size_t n = strlen(json);
        if (pInBuffer && dwInLen > 0) {
            if (n > dwInLen) n = dwInLen;
            memcpy(pInBuffer, json, n);
            logmsg("DEV_DAS_REQ user=%d: sent DAS %s:%d", (int)lUserID, g_public_ip.c_str(), g_listen_port);
        }
        return TRUE;
    }
    case ENUM_DEV_OFF:
        logmsg("DEV_OFF user=%d", (int)lUserID);
        return TRUE;
    case ENUM_DEV_ADDRESS_CHANGED:
        logmsg("DEV_ADDRESS_CHANGED user=%d", (int)lUserID);
        return TRUE;
    case ENUM_DEV_DAS_REREGISTER:
        logmsg("DEV_DAS_REREGISTER user=%d", (int)lUserID);
        return TRUE;
    case ENUM_DEV_DAS_PINGREO:
        return TRUE;
    case ENUM_DEV_DAS_EHOMEKEY_ERROR:
        logmsg("DEV_KEY_ERROR user=%d: ISUP key does not match the terminal", (int)lUserID);
        return TRUE;
    case ENUM_DEV_SESSIONKEY_ERROR:
        logmsg("DEV_SESSIONKEY_ERROR user=%d", (int)lUserID);
        return TRUE;
    case ENUM_DEV_SLEEP:
        logmsg("DEV_SLEEP user=%d", (int)lUserID);
        return TRUE;
    default:
        logmsg("register callback type=%u user=%d", (unsigned)dwDataType, (int)lUserID);
        return TRUE;
    }
}

static std::map<std::string, std::string> read_config(const char *path) {
    std::map<std::string, std::string> cfg;
    std::ifstream in(path);
    std::string line;
    while (std::getline(in, line)) {
        size_t hash = line.find('#');
        if (hash != std::string::npos) line = line.substr(0, hash);
        line = trim(line);
        if (line.empty()) continue;
        size_t eq = line.find('=');
        if (eq == std::string::npos) continue;
        cfg[trim(line.substr(0, eq))] = trim(line.substr(eq + 1));
    }
    return cfg;
}

static bool write_sms_curl_config() {
    std::string cfg_path = g_runtime_dir + "/sms-curl.conf";
    std::ofstream f(cfg_path, std::ios::binary | std::ios::trunc);
    if (!f) return false;
    f << "url = \"" << g_sms_agent_url << "/api/hikvision/events\"\n";
    f << "header = \"Content-Type: application/json\"\n";
    f << "header = \"Accept: application/json\"\n";
    f << "header = \"X-Agent-Key: " << g_sms_agent_key << "\"\n";
    f << "data-binary = \"@" << g_runtime_dir << "/sms-body.json\"\n";
    f << "silent\nshow-error\n";
    f.close();
    chmod(cfg_path.c_str(), 0600);
    return true;
}

int main(int argc, char **argv) {
    const char *conf_path = (argc > 1) ? argv[1] : "/etc/hik-isup/isup.conf";
    std::map<std::string, std::string> cfg = read_config(conf_path);

    std::string lib_dir = cfg.count("lib_dir") ? cfg["lib_dir"] : "/opt/hik-isup/lib";
    std::string log_dir = cfg.count("log_dir") ? cfg["log_dir"] : "/opt/hik-isup/logs";
    if (cfg.count("listen_ip")) g_listen_ip = cfg["listen_ip"];
    if (cfg.count("listen_port")) g_listen_port = atoi(cfg["listen_port"].c_str());
    if (cfg.count("public_ip")) g_public_ip = cfg["public_ip"];
    if (cfg.count("isup_key")) g_isup_key = cfg["isup_key"];
    if (cfg.count("alarm_tcp_port")) g_alarm_tcp_port = atoi(cfg["alarm_tcp_port"].c_str());
    if (cfg.count("alarm_udp_port")) g_alarm_udp_port = atoi(cfg["alarm_udp_port"].c_str());
    if (cfg.count("pic_port")) g_pic_port = atoi(cfg["pic_port"].c_str());
    if (cfg.count("sms_agent_url")) g_sms_agent_url = cfg["sms_agent_url"];
    while (!g_sms_agent_url.empty() && g_sms_agent_url.back() == '/') g_sms_agent_url.pop_back();
    if (cfg.count("sms_agent_key")) g_sms_agent_key = cfg["sms_agent_key"];
    if (cfg.count("sms_branch_id")) g_sms_branch_id = atoi(cfg["sms_branch_id"].c_str());
    if (cfg.count("sms_device_key")) g_sms_device_key = cfg["sms_device_key"];
    if (cfg.count("tz_offset_seconds")) g_tz_offset_sec = atol(cfg["tz_offset_seconds"].c_str());
    if (cfg.count("runtime_dir")) g_runtime_dir = cfg["runtime_dir"];
    while (!g_runtime_dir.empty() && g_runtime_dir.back() == '/') g_runtime_dir.pop_back();

    setvbuf(stdout, NULL, _IOLBF, 0);
    signal(SIGINT, on_signal);
    signal(SIGTERM, on_signal);
    signal(SIGPIPE, SIG_IGN);

    if (g_isup_key.empty()) {
        logmsg("ERROR: isup_key is not set in %s", conf_path);
        return 1;
    }
    if (g_sms_agent_url.empty() || g_sms_agent_key.empty() || g_sms_device_key.empty()) {
        logmsg("WARNING: SMS agent push is not configured (sms_agent_url/sms_agent_key/sms_device_key). Events will be logged but not pushed.");
    }
    logmsg("starting: config=%s listen=%s:%d public_ip=%s alarm_port=%d sms_url=%s",
           conf_path, g_listen_ip.c_str(), g_listen_port, g_public_ip.c_str(), g_alarm_tcp_port,
           g_sms_agent_url.empty() ? "(disabled)" : g_sms_agent_url.c_str());

    if (mkdir(g_runtime_dir.c_str(), 0700) != 0 && access(g_runtime_dir.c_str(), W_OK) != 0) {
        g_runtime_dir = "/tmp/hik-isup";
        mkdir(g_runtime_dir.c_str(), 0700);
    }
    if (!g_sms_agent_url.empty() && !g_sms_agent_key.empty() && !write_sms_curl_config()) {
        logmsg("WARNING: cannot write %s/sms-curl.conf", g_runtime_dir.c_str());
    }

    std::string crypto_path = lib_dir + "/libcrypto.so";
    std::string ssl_path = lib_dir + "/libssl.so";
    std::string com_path = lib_dir + "/HCAapSDKCom/";

    // CMS (registration) SDK init
    if (!NET_ECMS_SetSDKInitCfg(NET_EHOME_CMS_INIT_CFG_LIBEAY_PATH, (void *)crypto_path.c_str())) {
        logmsg("ERROR: SetSDKInitCfg crypto failed err=%u", (unsigned)NET_ECMS_GetLastError());
        return 1;
    }
    if (!NET_ECMS_SetSDKInitCfg(NET_EHOME_CMS_INIT_CFG_SSLEAY_PATH, (void *)ssl_path.c_str())) {
        logmsg("ERROR: SetSDKInitCfg ssl failed err=%u", (unsigned)NET_ECMS_GetLastError());
        return 1;
    }
    if (!NET_ECMS_Init()) {
        logmsg("ERROR: NET_ECMS_Init failed err=%u", (unsigned)NET_ECMS_GetLastError());
        return 1;
    }
    if (!NET_ECMS_SetSDKLocalCfg(COM_PATH, (void *)com_path.c_str())) {
        logmsg("WARNING: SetSDKLocalCfg COM_PATH failed err=%u", (unsigned)NET_ECMS_GetLastError());
    }
    NET_ECMS_SetLogToFile(3, (char *)log_dir.c_str(), FALSE);

    // Alarm SDK init
    bool alarm_ready = true;
    if (!NET_EALARM_SetSDKInitCfg(NET_EHOME_EALARM_INIT_CFG_LIBEAY_PATH, (void *)crypto_path.c_str())) {
        logmsg("WARNING: NET_EALARM_SetSDKInitCfg crypto failed err=%u", (unsigned)NET_EALARM_GetLastError());
        alarm_ready = false;
    }
    if (!NET_EALARM_SetSDKInitCfg(NET_EHOME_EALARM_INIT_CFG_SSLEAY_PATH, (void *)ssl_path.c_str())) {
        logmsg("WARNING: NET_EALARM_SetSDKInitCfg ssl failed err=%u", (unsigned)NET_EALARM_GetLastError());
        alarm_ready = false;
    }
    if (alarm_ready && !NET_EALARM_Init()) {
        logmsg("WARNING: NET_EALARM_Init failed err=%u", (unsigned)NET_EALARM_GetLastError());
        alarm_ready = false;
    }
    if (alarm_ready && !NET_EALARM_SetSDKLocalCfg(COM_PATH, (void *)com_path.c_str())) {
        logmsg("WARNING: NET_EALARM_SetSDKLocalCfg COM_PATH failed err=%u", (unsigned)NET_EALARM_GetLastError());
    }

    // Start the alarm listener (MQTT, TCP alarm port) before CMS, as in the SDK demo.
    if (alarm_ready) {
        NET_EHOME_ALARM_LISTEN_PARAM alarm_para;
        memset(&alarm_para, 0, sizeof(alarm_para));
        strncpy(alarm_para.struAddress.szIP, g_listen_ip.c_str(), sizeof(alarm_para.struAddress.szIP) - 1);
        alarm_para.struAddress.wPort = static_cast<WORD>(g_alarm_tcp_port);
        alarm_para.fnMsgCb = on_alarm;
        alarm_para.pUserData = NULL;
        alarm_para.byProtocolType = 2; // MQTT (ISUP 5.0)
        alarm_para.byUseCmsPort = 0;
        alarm_para.dwKeepAliveSec = 30;
        alarm_para.dwTimeOutCount = 3;
        g_alarm_handle = NET_EALARM_StartListen(&alarm_para);
        if (g_alarm_handle < 0) {
            logmsg("WARNING: NET_EALARM_StartListen failed on %s:%d err=%u",
                   g_listen_ip.c_str(), g_alarm_tcp_port, (unsigned)NET_EALARM_GetLastError());
            NET_EALARM_Fini();
            alarm_ready = false;
            g_alarm_handle = -1;
        } else {
            logmsg("Alarm listen started on %s:%d (handle=%d, protocol=MQTT)",
                   g_listen_ip.c_str(), g_alarm_tcp_port, (int)g_alarm_handle);
        }
    }

    NET_EHOME_CMS_LISTEN_PARAM para;
    memset(&para, 0, sizeof(para));
    strncpy(para.struAddress.szIP, g_listen_ip.c_str(), sizeof(para.struAddress.szIP) - 1);
    para.struAddress.wPort = static_cast<WORD>(g_listen_port);
    para.fnCB = on_register;
    para.pUserData = NULL;
    para.dwKeepAliveSec = 30;
    para.dwTimeOutCount = 3;

    LONG handle = NET_ECMS_StartListen(&para);
    if (handle < 0) {
        logmsg("ERROR: NET_ECMS_StartListen failed err=%u", (unsigned)NET_ECMS_GetLastError());
        if (g_alarm_handle >= 0) { NET_EALARM_StopListen(g_alarm_handle); NET_EALARM_Fini(); }
        NET_ECMS_Fini();
        return 1;
    }
    logmsg("CMS listen started on %s:%d (handle=%d). Waiting for terminals.", g_listen_ip.c_str(), g_listen_port, (int)handle);

    std::thread worker(sms_worker);

    while (!g_stop) sleep(1);

    logmsg("stopping");
    {
        std::lock_guard<std::mutex> lk(g_q_mutex);
        g_q_stop = true;
    }
    g_q_cv.notify_all();
    worker.join();
    if (g_alarm_handle >= 0) {
        NET_EALARM_StopListen(g_alarm_handle);
        NET_EALARM_Fini();
    }
    NET_ECMS_StopListen(handle);
    NET_ECMS_Fini();
    return 0;
}
