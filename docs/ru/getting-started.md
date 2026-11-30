---
id: getting-started
title: "Начало работы"
sidebar_position: 2
---

# Начало работы

В установленной Evolution CMS откройте каталог `core`. Установите ветку разработки и примените миграцию схемы sLMS:

```sh
php artisan package:installrequire seiger/slms dev-main
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

При обновлении установленного пакета снова выполните команду миграции. Миграция добавит недостающие таблицы и поля и сохранит данные существующих курсов.

Откройте в менеджере **Модули → Курсы**. Чтобы добавить курс, перейдите на вкладку **Курсы**.
