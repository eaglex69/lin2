# Сезонный пропуск: настройка существующей базы

Сделайте резервную копию базы перед изменением схемы. На новой установке таблицы уже есть в `shema.sql`. Если веб-пользователю БД запрещён CREATE, администратор может один раз выполнить в **той же базе игры** через phpMyAdmin или MySQL:

```sql
CREATE TABLE IF NOT EXISTS `season_config` (`season` varchar(32) NOT NULL, `started` int unsigned NOT NULL, PRIMARY KEY (`season`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
CREATE TABLE IF NOT EXISTS `season_tasks` (`season` varchar(32) NOT NULL, `user_id` int NOT NULL, `task_id` int NOT NULL, `period` varchar(16) NOT NULL, `points` int NOT NULL, PRIMARY KEY (`season`,`user_id`,`task_id`,`period`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
CREATE TABLE IF NOT EXISTS `season_claims` (`season` varchar(32) NOT NULL, `user_id` int NOT NULL, `gender` varchar(2) NOT NULL, `delivered` int NOT NULL DEFAULT 0, PRIMARY KEY (`season`,`user_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
```

У пользователя БД игры должны быть SELECT и INSERT для таблиц сезона, UPDATE для `season_claims`, SELECT для `users` и `zad_vzyato`, SELECT/INSERT для `item`. Таблицы заданий должны существовать: их обычно создаёт страница заданий. Настройки соединения находятся в `inc/config.php` на сервере. Веб-пользователю не нужен CREATE для таблиц сезона, если они уже созданы.

Для выдачи комплекта дополнительно нужны поле и уникальный индекс `season_award` в `item`. Сначала проверьте:

```sql
SHOW COLUMNS FROM `item` LIKE 'season_award';
SHOW INDEX FROM `item` WHERE `Column_name`='season_award' AND `Non_unique`=0;
```

Если поле отсутствует, администратор выполняет `ALTER TABLE item ADD COLUMN season_award varchar(64) DEFAULT NULL;`. Если уникальный индекс отсутствует, выполняет `ALTER TABLE item ADD UNIQUE KEY season_award_unique (season_award);`. Не повторяйте эти операции, если поле или индекс уже существуют. Либо предоставьте приложению право ALTER на `item`, и оно попытается добавить их при получении награды.

Если ошибка остаётся, проверьте серверный журнал PHP: запись `Season pass [schema]`, `[config]`, `[sync]` или `[points]` содержит код и текст MySQL. Не публикуйте журнал целиком и не отправляйте пароли. Причина может быть не в правах: в старой схеме разные сортировки поля имени в `users` и `zad_vzyato`; приложение теперь явно задаёт совместимую сортировку при синхронизации. После устранения ошибки обновите страницу. Система сохраняет старые записи полученных заданий при неудачной синхронизации; учитываются задания, полученные не раньше начала созданного сезона.

## Награды за каждый уровень

Для безопасного однократного начисления адены, Coin of Luck и опыта в `users` хранится битовая маска наград именно сезона `winter-1`. При первом открытии пропуска приложение пытается добавить поле самостоятельно. Если у пользователя БД нет права ALTER, администратор должен проверить поле и при его отсутствии выполнить:

```sql
SHOW COLUMNS FROM `users` LIKE 'season_winter1_rewards';
ALTER TABLE `users` ADD COLUMN `season_winter1_rewards` INT UNSIGNED NOT NULL DEFAULT 0;
```

Права SELECT и UPDATE для `users` необходимы. Награда первого уровня доступна сразу; за уровни 6, 12, 18, 24 и 30 выдаются части существующего комплекта. Состояние ранее полученного комплекта сохраняется. Начисление валюты, опыта и отметки уровня выполняется одним UPDATE; при неудачной выдаче предмета можно повторить получение без повторного начисления валюты. Как и прежде, при аварии между вставкой предмета и сохранением отметки MyISAM не гарантирует атомарность: если предмет удалить до восстановления, возможна повторная выдача. Не удаляйте предметы до сообщения об успешном получении.

## Настройка наград в админке

В «Админка → Награды сезонного пропуска» можно для каждого уровня изменить адену, Coin of Luck и опыт и выбрать дополнительную вещь из каталога обычного магазина. Ноль отключает начисление соответствующей валюты; предмет можно не выбирать. Изначальные части зимнего комплекта остаются на уровнях 6, 12, 18, 24 и 30. Сохранённые изменения применяются к ещё не полученным наградам; уже полученные уровни повторно не выдаются. Если выдача дополнительного предмета началась до изменения настроек, повторная попытка продолжит выдачу прежнего предмета.

Приложение создаёт две новые таблицы автоматически при наличии CREATE. Если этого права нет, администратор БД после резервного копирования может выполнить:

```sql
CREATE TABLE IF NOT EXISTS `season_rewards` (`season` varchar(32) NOT NULL, `level` tinyint unsigned NOT NULL, `money` bigint unsigned NOT NULL, `coin` int unsigned NOT NULL, `exp` bigint unsigned NOT NULL, `item_id` int unsigned NOT NULL DEFAULT 0, PRIMARY KEY (`season`,`level`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
CREATE TABLE IF NOT EXISTS `season_bonus_claims` (`season` varchar(32) NOT NULL, `user_id` int NOT NULL, `level` tinyint unsigned NOT NULL, `item_data` text NOT NULL, `delivered` tinyint NOT NULL DEFAULT 0, PRIMARY KEY (`season`,`user_id`,`level`)) ENGINE=MyISAM DEFAULT CHARSET=utf8;
```

Нужны SELECT и INSERT для обеих таблиц, UPDATE для обеих, SELECT для `shop`. При аварии между вставкой дополнительной вещи и фиксацией выдачи MyISAM не обеспечивает общую транзакцию: уникальная метка предотвращает повторную выдачу, пока вещь существует; если вещь удалить до записи отметки, возможна повторная выдача. Не удаляйте предмет при незавершённой выдаче.
