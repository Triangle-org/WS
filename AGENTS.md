# WS

## Пакет

Composer-проект `triangle/ws` требует PHP `^8.4.1`, Engine 9, Engine-WS 2, Console 2, Database 2.1 и Events 2. PSR-4 namespaces приложения объявляются явно.

## Проверки

- `composer validate --strict --no-check-publish --no-interaction`
- `composer test --no-interaction` — config/runtime helper, CLI boot, loopback handshake, Origin rejection и обмен кадром.
- `composer audit --locked --no-interaction --abandoned=report`

## Ограничения

Текущий WS starter запускается с одним worker; групповые рассылки ограничены процессом. Не описывай это как межпроцессную доставку. Проверки Composer не заменяют эксплуатационные тесты на целевом окружении.
