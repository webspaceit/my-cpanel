// Hikvision ISUP 5.0 CMS registration server (official Hikvision ISUP SDK for Linux64).
// Listens for Hikvision devices, accepts their registration, sends the ISUP 5.0
// encryption key and stores the device session key.

#include "HCISUPCMS.h"

#include <cstdio>
#include <cstdlib>
#include <cstring>
#include <cstdarg>
#include <csignal>
#include <ctime>
#include <unistd.h>
#include <string>
#include <map>
#include <fstream>

static volatile sig_atomic_t g_stop = 0;

static std::string g_listen_ip = "0.0.0.0";
static int g_listen_port = 7660;
static std::string g_public_ip = "204.12.233.110";
static std::string g_isup_key;
static int g_alarm_tcp_port = 7663;
static int g_alarm_udp_port = 7662;
static int g_pic_port = 6011;

static void on_signal(int) { g_stop = 1; }

static void logmsg(const char *fmt, ...) {
    char ts[32];
    time_t now = time(NULL);
    struct tm tmv;
    localtime_r(&now, &tmv);
    strftime(ts, sizeof(ts), "%Y-%m-%d %H:%M:%S", &tmv);
    char line[2048];
    va_list ap;
    va_start(ap, fmt);
    vsnprintf(line, sizeof(line), fmt, ap);
    va_end(ap);
    printf("%s %s\n", ts, line);
    fflush(stdout);
}

static std::string trim(const std::string &s) {
    size_t a = 0, b = s.size();
    while (a < b && (s[a] == ' ' || s[a] == '\t' || s[a] == '\r' || s[a] == '\n')) a++;
    while (b > a && (s[b - 1] == ' ' || s[b - 1] == '\t' || s[b - 1] == '\r' || s[b - 1] == '\n')) b--;
    return s.substr(a, b - a);
}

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
        logmsg("DEV_SESSIONKEY user=%d device_id=%s set=%d err=%u",
               (int)lUserID, field_str(sk.sDeviceID, sizeof(sk.sDeviceID)).c_str(),
               (int)ok, (unsigned)NET_ECMS_GetLastError());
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

    setvbuf(stdout, NULL, _IOLBF, 0);
    signal(SIGINT, on_signal);
    signal(SIGTERM, on_signal);
    signal(SIGPIPE, SIG_IGN);

    if (g_isup_key.empty()) {
        logmsg("ERROR: isup_key is not set in %s", conf_path);
        return 1;
    }
    logmsg("starting: config=%s listen=%s:%d public_ip=%s", conf_path, g_listen_ip.c_str(), g_listen_port, g_public_ip.c_str());

    std::string crypto_path = lib_dir + "/libcrypto.so";
    std::string ssl_path = lib_dir + "/libssl.so";
    std::string com_path = lib_dir + "/HCAapSDKCom/";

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
        NET_ECMS_Fini();
        return 1;
    }
    logmsg("CMS listen started on %s:%d (handle=%d). Waiting for terminals.", g_listen_ip.c_str(), g_listen_port, (int)handle);

    while (!g_stop) sleep(1);

    logmsg("stopping");
    NET_ECMS_StopListen(handle);
    NET_ECMS_Fini();
    return 0;
}
