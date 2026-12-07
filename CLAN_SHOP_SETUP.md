# Клановый магазин

Магазин находится в управлении кланом. Покупки делает лидер клана уровня 10 и выше, оплачивая их репутацией клана (`clan.rep`), и выбирает получателя из текущих участников с именами не длиннее 10 символов: именно столько вмещает поле владельца `item.usr` в исходной схеме. В инвентарь вещь попадает с продажной ценой 0 аден: репутация не превращается в адену. Доступны 147 новых предметов: девять типов оружия и двенадцать видов брони и украшений для каждого грейда NG–R. Цены — от 1 до 7 очков репутации. Существующие товары и их цены не перезаписываются.

В старом интерфейсе встречалась ссылка на таблицу `clan_shop`, тогда как поставляемая схема содержит `shop_clan`. Новый магазин использует `shop_clan`, не удаляя старую таблицу при её наличии. Существующие товары, если они лежат только в `clan_shop`, автоматически не переносятся: перед переносом проверьте и согласуйте их содержимое и цены с администратором.

Для первого запуска приложению нужны SELECT и INSERT в `shop_clan`, CREATE для таблицы заказов и ALTER для `clan` и `item`. Если CREATE или ALTER недоступны приложению, администратор БД может после резервного копирования проверить поля и индекс и добавить только отсутствующие:

```sql
CREATE TABLE IF NOT EXISTS `clan_shop_orders` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, `clan_id` int NOT NULL, `recipient` varchar(15) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL, `item_data` text NOT NULL, `delivered` tinyint NOT NULL DEFAULT 0, PRIMARY KEY (`id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
SHOW COLUMNS FROM `clan` LIKE 'shop_pending_order';
-- Выполнить следующую строку только если поле отсутствует:
ALTER TABLE `clan` ADD COLUMN `shop_pending_order` bigint unsigned NOT NULL DEFAULT 0;
SHOW COLUMNS FROM `item` LIKE 'clan_shop_award';
-- Выполнить следующую строку только если поле отсутствует:
ALTER TABLE `item` ADD COLUMN `clan_shop_award` varchar(64) DEFAULT NULL;
SHOW INDEX FROM `item` WHERE `Column_name`='clan_shop_award' AND `Non_unique`=0;
-- Выполнить следующую строку только если уникальный индекс отсутствует:
ALTER TABLE `item` ADD UNIQUE KEY `clan_shop_award_unique` (`clan_shop_award`);
```

Кроме этого нужны SELECT/INSERT/UPDATE/DELETE для `clan_shop_orders`, SELECT/UPDATE для `clan`, SELECT для `users`, SELECT/INSERT для `item` и возможность использовать `GET_LOCK`. При неудачной выдаче оплаченный заказ сохраняется, повторное открытие магазина пытается завершить его; новую покупку и роспуск клана до завершения выполнить нельзя. На MyISAM общая транзакция нескольких таблиц недоступна: если сервер упал после вставки вещи, но до записи завершения, уникальная метка защищает от повторной выдачи, пока вещь существует. Не удаляйте полученную вещь до успешного завершения заказа — иначе возможна повторная выдача. При оставшейся проблеме администратор должен проверить `clan.shop_pending_order`, заказ и вещь с соответствующим `clan_shop_award`, не обнуляя указатель вслепую.
