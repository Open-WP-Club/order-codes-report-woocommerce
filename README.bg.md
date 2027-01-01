# Order Codes Report for WooCommerce

[English](README.md)

Дава на клиентите ви таблица с продуктовите кодове във всяка поръчка: SKU, EAN/GTIN, MPN, код по Комбинираната номенклатура (КН8/HS), държава на произход и митническо описание. Файлът се прикача към избраните имейли за поръчка и може да се изтегли от **Моят профил → Поръчки**.

Създаден е за български магазини, чиито бизнес клиенти трябва да посочват КН8 кода на закупените стоки в одитния файл SAF-T, но работи за всеки магазин, чиито клиенти искат продуктови кодове.

## Как работи

- **Без нови продуктови полета.** Плъгинът чете полетата, които WooCommerce вече има: SKU, GTIN/EAN и MPN в **Данни за продукта → Наличност**, и кода на стоката, държавата на произход и митническото описание в **Данни за продукта → Доставка → Митници** (WooCommerce 11.3+). Попълнете ги ръчно, чрез импорта на продукти от CSV (колони `Commodity code (HS code)`, `Country of origin`) или през REST API.
- **Кодовете се пазят към поръчката.** При създаване на поръчка кодовете на всеки ред се копират в нея. Промяна на продукта по-късно не променя справките за минали поръчки. Поръчки отпреди инсталирането на плъгина получават кодовете си при първото генериране на справка.
- **Вариациите** използват своите кодове, а за празните вземат тези на основния продукт.
- **Възстановяванията** се отчитат: възстановените количества се изваждат, а изцяло възстановените редове не се показват.

## Настройки

**WooCommerce → Order Codes Report**

| Настройка | Какво прави |
| --- | --- |
| Формат на файла | Excel (XLSX, по подразбиране) пази кодовете като текст и водещите нули не се губят. CSV е в UTF-8 с BOM и разделител точка и запетая или запетая. XLSX изисква PHP разширението `zip`; без него плъгинът изпраща CSV. |
| Колони | SKU, Продукт, EAN / GTIN, MPN, Код на стоката, Държава на произход, Митническо описание, Количество. |
| Прикачване към имейли | Всеки имейл на WooCommerce към клиента, например *Завършена поръчка* или *Фактура*. |
| Клиенти | Всички клиенти или само тези с избраните роли (например ролята ви за търговци на едро или B2B). Гостите нямат роля. |
| Моят профил | Добавя бутон **Продуктови кодове** към платените поръчки в „Моят профил“. |

Мениджърите на магазина могат да изтеглят справката за всяка поръчка от екрана за редакция на поръчката.

## Изисквания

- WordPress 6.8+
- WooCommerce 11.3+ (работи и с по-стари версии, но без митническите полета)
- PHP 8.2+

## Правна бележка

Плъгинът предава кодовете, които сте въвели; не ги проверява спрямо Комбинираната номенклатура и не създава SAF-T файл. Попитайте счетоводителя си какви кодове са нужни на клиентите ви.

## Лиценз

GPL v2 или по-нов.

<!-- OPENWPCLUB_SPONSORS_START -->
## Open-source supporters

These companies help keep Open WP Club plugins free and maintained.

<a href="https://openwpclub.com/sponsors/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/supporters-dark.png"><img src="https://openwpclub.com/sponsorship/supporters.png" alt="Open WP Club supporters" width="960"></picture></a>

## Sponsored placements

Clearly labelled promotional campaigns, separate from our supporters.

<a href="https://openwpclub.com/advertise/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/repos/order-codes-report-woocommerce/campaigns-dark.png"><img src="https://openwpclub.com/sponsorship/repos/order-codes-report-woocommerce/campaigns.png" alt="Open WP Club sponsored placements" width="960"></picture></a>

[Support our work](https://openwpclub.com/sponsors/) · [Discuss a campaign](https://openwpclub.com/advertise/)
<!-- OPENWPCLUB_SPONSORS_END -->
