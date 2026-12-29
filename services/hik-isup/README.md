# Hikvision ISUP 5.0 CMS + alarm server

`isup-cms.cpp` is a small server built with the official Hikvision ISUP SDK for
Linux64 (V2.5.1.35). It has two listeners:

- **CMS (TCP/UDP 7660):** accepts ISUP 5.0 terminals, sends the ISUP key, and
  keeps the device session key (for both the CMS and Alarm SDK).
- **Alarm (TCP 7663, MQTT):** receives ISAPI access events (card/face marks)
  from the terminal and pushes them to the school system attendance sync
  endpoint `POST {sms_agent_url}/api/hikvision/events` with header
  `X-Agent-Key`. The school system matches the employee number and writes the
  student/teacher/staff attendance registers.

The alarm listener only needs outbound connections from the terminal, so it
does not depend on the school PC relay.

## Server layout (VPS)

- `/opt/hik-isup/bin/isup-cms` - server binary
- `/opt/hik-isup/src/` - source, config sample, systemd unit
- `/opt/hik-isup/lib/` - Hikvision SDK libraries (`libHCISUPCMS.so`,
  `libHCISUPAlarm.so`, `libhpr.so`, `libcrypto.so`, `libssl.so`,
  `HCAapSDKCom/`, ...)
- `/opt/hik-isup/include/` - SDK headers (`HCISUPCMS.h`, `HCISUPAlarm.h`,
  `HCISUPPublic.h`)
- `/etc/hik-isup/isup.conf` - config (ports, public IP, ISUP key, SMS push)
- Service: `hik-isup.service`; logs: `journalctl -u hik-isup`
- Firewall: open `7660/tcp`, `7660/udp` and `7663/tcp`

## Build

```sh
cd /opt/hik-isup
g++ -std=c++17 -O2 -o bin/isup-cms src/isup-cms.cpp -Iinclude -Llib \
    -lHCISUPCMS -lHCISUPAlarm -lhpr -pthread -Wl,-rpath,/opt/hik-isup/lib
```

## Config keys
```
listen_ip = 0.0.0.0
listen_port = 7660
public_ip = 204.12.233.110
isup_key = <same key as the terminal>
alarm_tcp_port = 7663       # alarm listen port (MQTT)
alarm_udp_port = 7662
pic_port = 6011
sms_agent_url = https://sms.rosegardenhs.edu.bd
sms_agent_key = <HIKVISION_AGENT_KEY from the school system .env>
sms_branch_id = 1
sms_device_key = <sha256 of the lowercase HIKVISION_ISAPI_BASE_URL>
tz_offset_seconds = 21600   # Asia/Dhaka (UTC+6)
runtime_dir = /run/hik-isup
```
The push is off when `sms_agent_url`, `sms_agent_key` or `sms_device_key` is
empty; events are then only logged.

## Terminal settings

- ISUP tab: server address `204.12.233.110`, port `7660`, ISUP 5.0, Device ID,
  and **Encryption Key = the `isup_key` value** (press Save after typing the key).
- ISUP Listening: alarm center `204.12.233.110`, port `7663` (optional: the
  server sends this on device login).
- Register Status must show **Online**. `DEV_KEY_ERROR` in the log means the
  key typed on the terminal does not match `isup_key`.

## Notes

- The school system's own cron poll (`HIKVISION_ISAPI_BASE_URL` via the school
  PC relay) can stay enabled. Both paths send the same `device_key`; the
  school system de-duplicates by device, person, day and direction.
- To see pushed events: `journalctl -u hik-isup | grep -E "ALARM|SMS"`.
