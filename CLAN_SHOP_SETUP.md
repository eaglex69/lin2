# Клановый магазин и казна

Любой участник может внести от 1 до 1 000 000 000 аден за раз через «Комната клана → Положить адену в казну». Деньги списываются с персонажа и зачисляются в `clan.aden`, отдельно от CoL и старых налоговых поступлений в `clan.money`. Вывод аден из казны не добавлен. Лидер клана уровня 10+ покупает вещи за адену из казны и выбирает получателя из участников с именем до 10 символов (ограничение `item.usr`). Репутация больше не начисляется и не используется; старое поле `clan.rep` остаётся в существующих базах без удаления.

Доступны 147 созданных предметов. Цены грейдов NG/D/C/B/A/S/R: 2 500 / 120 000 / 650 000 / 1 800 000 / 3 500 000 / 6 500 000 / 14 000 000 аден. При первом открытии магазина старые стандартные цены 1–7 репутации переводятся в адену только для предметов этого каталога с исходной ценой и уровнем; остальные товары и изменённые цены не перезаписываются. Оплаченные ранее покупки за репутацию сохраняются и довыдаются без повторного списания. Продажная цена выдаваемой вещи — 0 аден.

В старом интерфейсе встречалась таблица `clan_shop`, а в схеме — `shop_clan`. Магазин использует `shop_clan`. Товары, находящиеся только в старой `clan_shop`, автоматически не переносятся.

На MyISAM нет общей транзакции персонажа и клана. Перевод сохраняет резерв на строке пользователя и маркер зачисления на строке клана, используя общую блокировку с покупкой и роспуском; повторный запрос завершает незавершённый перевод без двойного начисления. Если запрос прервался, откройте казну ещё раз или войдите в игру. Роспуск клана блокируется при незавершённых переводах. Не удаляйте вручную записи или маркеры до выяснения состояния перевода. Если восстановление не проходит, администратор должен проверить `users.clan_deposit_target`, `users.clan_deposit_amount`, `users.clan_deposit_credited` и `clan.treasury_pending_user`.

Приложению требуются SELECT/UPDATE для `users` и `clan`, SELECT/INSERT/UPDATE для `shop_clan`, SELECT/INSERT/UPDATE/DELETE для `clan_shop_orders`, SELECT/INSERT для `item`, а также `GET_LOCK`; для первой установки схемы — CREATE и ALTER. Если ALTER недоступен, после резервного копирования администратор может добавить только отсутствующие поля:

```sql
SHOW COLUMNS FROM `users` LIKE 'clan_deposit_%';
SHOW COLUMNS FROM `clan` LIKE 'treasury_pending_user';
-- Каждую строку выполнить только если соответствующего поля нет:
ALTER TABLE `users` ADD COLUMN `clan_deposit_amount` bigint NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `clan_deposit_target` int NOT NULL DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `clan_deposit_credited` tinyint NOT NULL DEFAULT 0;
ALTER TABLE `clan` ADD COLUMN `treasury_pending_user` int NOT NULL DEFAULT 0;
```

Существующему магазину также необходимы `clan.shop_pending_order`, таблица `clan_shop_orders`, `item.clan_shop_award` и уникальный индекс по нему; они включены в `shema.sql` и автоматически добавляются при первом запуске магазина. Если права приложению не выданы, администратор может добавить их вручную, предварительно проверив наличие:

```sql
CREATE TABLE IF NOT EXISTS `clan_shop_orders` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, `clan_id` int NOT NULL, `recipient` varchar(15) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL, `item_data` text NOT NULL, `delivered` tinyint NOT NULL DEFAULT 0, PRIMARY KEY (`id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
SHOW COLUMNS FROM `clan` LIKE 'shop_pending_order';
SHOW COLUMNS FROM `item` LIKE 'clan_shop_award';
SHOW INDEX FROM `item` WHERE `Column_name`='clan_shop_award' AND `Non_unique`=0;
-- Выполнить только отсутствующие изменения:
ALTER TABLE `clan` ADD COLUMN `shop_pending_order` bigint unsigned NOT NULL DEFAULT 0;
ALTER TABLE `item` ADD COLUMN `clan_shop_award` varchar(64) DEFAULT NULL;
ALTER TABLE `item` ADD UNIQUE KEY `clan_shop_award_unique` (`clan_shop_award`);
```

При сбое выдачи предмета оплаченный заказ сохраняется и восстанавливается при открытии магазина. Пока выдача не завершена, не удаляйте вещь: уникальная метка защищает от повторной выдачи, пока она существует. Администратор может проверить `clan.shop_pending_order`, соответствующий заказ и вещь с `clan_shop_award`, не обнуляя указатель вслепую.
