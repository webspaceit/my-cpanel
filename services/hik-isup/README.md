# Hikvision ISUP 5.0 CMS server

`isup-cms.cpp` is a small registration server built with the official Hikvision
ISUP SDK for Linux64 (V2.5.1.35). It accepts ISUP 5.0 terminals on TCP/UDP 7660,
sends the ISUP key, and keeps the device session key.

## Server layout (VPS)

- `/opt/hik-isup/bin/isup-cms` - server binary
- `/opt/hik-isup/src/` - source, config sample, systemd unit
- `/opt/hik-isup/lib/` - Hikvision SDK libraries (`libHCISUPCMS.so`, `libhpr.so`,
  `libcrypto.so`, `libssl.so`, `HCAapSDKCom/`, ...)
- `/opt/hik-isup/include/` - SDK headers (`HCISUPCMS.h`, `HCISUPPublic.h`, ...)
- `/etc/hik-isup/isup.conf` - config (listen port, public IP, ISUP key, ports)
- Service: `hik-isup.service`; logs: `journalctl -u hik-isup`

## Build

```sh
cd /opt/hik-isup
g++ -O2 -o bin/isup-cms src/isup-cms.cpp -Iinclude -Llib -lHCISUPCMS -lhpr \
    -Wl,-rpath,/opt/hik-isup/lib
```

## Terminal settings

- Server address: `204.12.233.110`, port `7660`
- ISUP version: 5.0
- Encryption key: the `isup_key` value in `/etc/hik-isup/isup.conf`
- Device ID: the ID you set on the terminal (the server accepts and logs it)

After you change `isup_key`, run `systemctl restart hik-isup`.
