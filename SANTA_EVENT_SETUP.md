# Поймай Деда Мороза

На обычном переходе по городу, окрестностям, сумке, странице персонажа или управлению кланом вероятность нападения составляет 25% при каждом подходящем переходе. Между появлениями одного персонажа — не меньше 30 минут. Во время другого боя нападение не начинается; существующий бой имеет приоритет. Дед Мороз автоматически переводит персонажа на свою страницу боя: встреча не истекает, её нужно завершить атакой либо кнопкой «Сбежать без награды». Она сохраняется при перезаходе. Выход из аккаунта и переключение персонажа остаются доступными.

Бой работает через AJAX с резервным POST без JavaScript. При обрыве соединения необходимо обновить страницу; клиент не повторяет ход автоматически. Используются обычная атака, расчёт урона окрестностей и клановые бонусы. Умения, питомцы и Soulshots в этом мини-бою не расходуются. Здоровье игрока общее с игрой; при поражении нужно воскреснуть.

Победа даёт 50 000–100 000 аден, 200 000 опыта, 10–50 CoL и 10–50 снежинок (`users.ig`, валюта новогоднего магазина). Выплата и состояние победы обновляются одним запросом к строке игрока: повторный запрос не выдаёт награду снова. Объявление о победе публикуется в общий чат зелёным; оно имеет уникальный ключ и при ошибке отправки повторяется на следующем запросе игрока. До успешной публикации новая встреча не начнётся.

Для существующей базы на первом подходящем переходе приложению требуется право ALTER для таблиц `users` и `komentarai`; при его отсутствии администратор может добавить отсутствующие поля и уникальный индекс вручную после резервного копирования:

```sql
SHOW COLUMNS FROM `users` LIKE 'santa_%';
SHOW COLUMNS FROM `komentarai` LIKE 'santa_event_key';
SHOW INDEX FROM `komentarai` WHERE `Column_name`='santa_event_key' AND `Non_unique`=0;
-- Выполнить только отсутствующие пункты:
ALTER TABLE `users` ADD COLUMN `santa_hp` int NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_maxhp` int NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_state` tinyint NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_until` int unsigned NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_next` int unsigned NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_money` int NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_coin` int NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_snow` int NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `santa_announced` tinyint NOT NULL DEFAULT 1;
ALTER TABLE `komentarai` ADD COLUMN `santa_event_key` varchar(64) DEFAULT NULL;
ALTER TABLE `komentarai` ADD UNIQUE KEY `santa_event_key_unique` (`santa_event_key`);
```

Для свежей установки поля и индекс включены в `shema.sql`. Пока необходимые изменения схемы недоступны, новые встречи не запускаются. Старые активные встречи сохраняются после миграции; `santa_until` оставлен для совместимости и больше не ограничивает продолжительность боя.
