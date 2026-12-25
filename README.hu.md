# budapest-transit-delays-wp

[English](README.md)

WordPress-plugin, amely megmutatja, mennyire pontosak a budapesti közösségi közlekedés vonalai. A nyílt [Késésfigyelő](https://kesesfigyelo.armands.dev) API-t olvassa, amely percenként gyűjti a BKK GTFS Realtime járműpozícióit.

![Áttekintő blokk, egy villamos- és egy buszvonal](docs/screenshot-1.png)

## Kipróbálás

Dockerrel, a repó klónjából:

```sh
./bin/demo.sh            # vagy: ./bin/demo.sh hu   (magyar nyelvű oldal)
```

Elindít egy WordPress 7.2-t MariaDB-vel a <http://127.0.0.1:8089> címen, aktiválja a plugint, és a `/transit-delays/` címen létrehoz egy demóoldalt mindkét blokkal és egy shortcode-dal. A `/wp-admin/` felületre `admin` / `admin` adatokkal belépve saját blokkok is felvehetők. A `./bin/demo.sh wp transit-delays line 1` WP-CLI-parancsot futtat benne, a `./bin/demo.sh stop` mindent eltávolít.

Meglévő oldalon: a zip letölthető a Releases oldalról (vagy előállítja a `./bin/build.sh`), majd Bővítmények → Új hozzáadása → Bővítmény feltöltése.

## Mit ad hozzá

| Elem | Mit mutat |
|---|---|
| **Vonal pontossága** blokk / `[budapest_transit_line line="1" hours="24" stops="yes"]` | A legalább 5 percet késő megfigyelések aránya, átlagos késés, a legutóbbi óra mediánja és 90. percentilise, óránkénti medián grafikon, a legrosszabb megállók. Időablak: 1–72 óra. |
| **A hálózat most** blokk / `[budapest_transit_overview trend="yes"]` | Hálózati medián késés, késésben lévő vonalak, az aktuális perc járműpozíciói, a legrosszabb vonal, a gyűjtő rendelkezésre állása, 24 órás trend. |
| `wp transit-delays status` | Az API címe, és hogy válaszol-e. |
| `wp transit-delays line <vonal> [--hours=<n>] [--format=json]` | Azok a számok, amelyeket egy vonalblokk mutatna. |
| `wp transit-delays refresh [<vonal>...]` | Frissíti a gyorsítótárban lévő áttekintést, vonallistát és a megadott vonalakat; ha valamelyik nem sikerül, nem nulla kóddal lép ki. |
| Beállítások → Budapest Transit Delays | Az API alap-URL-je (csak https), saját példányhoz. |

A vonal megadható rövid névvel (`1`, `M2`, `7E`) vagy BKK route-azonosítóval (`3010`). Ha egy rövid név több módban is létezik, a sorrend: metró, villamos, troli, busz, vasút, hajó.

## Tervezési döntések

- **Szerveroldali renderelés, front-end JavaScript nélkül.** A látogató sima HTML-t kap, beágyazott SVG-grafikonnal. Az API-t a szerver hívja, így a látogatók IP-címe nem jut el hozzá.
- **Hiba esetén a régi adatot mutató gyorsítótár transientekben.** Minden válasz egy napig megmarad. Frissítés az API saját gyorsítótár-idejének lejárta után történik (áttekintés 60 mp, vonal 300 mp, vonallista 3600 mp). Ha a frissítés nem sikerül, a régi példány jelenik meg, figyelmeztetéssel. Hiba után a plugin 60 másodpercig nem hívja újra az API-t, így egy kiesés nem lassít le minden oldalletöltést. Egy adatbázis-zár (`GET_LOCK`) miatt egyszerre csak egy oldalletöltés frissít egy kulcsot, akkor is, ha még nincs mentett példány.
- **Hibaüzenet csak szerkesztőknek.** Ha az API nem érhető el, és nincs mentett példány, a látogató nem lát semmit.
- **Nincs build-lépés.** A szerkesztői szkript a `wp.*` globálisokat használja; a függőségeit az `assets/editor.asset.php` sorolja fel.
- **Tesztelt, WordPresstől független osztályok.** Az `Api_Client`, `Cache`, `Line_Summary`, `Routes` és `Renderer` nem igényel WordPresst; a PHPUnit néhány egyszerű helyettesítő függvénnyel futtatja őket.
- **GPL-2.0-or-later**, ahogy a WordPress-pluginkönyvtár elvárja. A többi repóm MIT-licences.

## Fejlesztés

Csak Docker kell hozzá.

```sh
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app -e COMPOSER_HOME=/tmp/c composer:2 install
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpunit
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpcs
./bin/translations.sh   # a languages/budapest-transit-delays-hu_HU.po szerkesztése után
```

A kód a WordPress Coding Standards (WPCS 3) és a PHPCompatibilityWP (PHP 8.1+) szabályait követi. A CI GitHub Actionsön és GitLab CI-on PHP 8.1–8.4 alatt futtatja a PHPUnitot, valamint a PHPCS-t.

Kézzel tesztelve WordPress 7.2-n, PHP 8.3-mal és MariaDB 11-gyel: mindkét blokk a szerkesztőben és a front enden, a shortcode-ok, a vonalválasztó REST-végpont, a WP-CLI-parancsok és a magyar fordítás, bekapcsolt `WP_DEBUG` mellett, figyelmeztetés nélkül.

## Kapcsolódó

- [budapest-transit-delays-v3](https://github.com/bozsikarmand/budapest-transit-delays-v3) – a Cloudflare Workers-alapú gyűjtő és API, amelyet a plugin olvas.
- [budapest-transit-delays-laravel](https://github.com/bozsikarmand/budapest-transit-delays-laravel) és [budapest-transit-delays-apex](https://github.com/bozsikarmand/budapest-transit-delays-apex) – ugyanez a rendszer Laravelben és Oracle APEX-ben.

## Licenc

GPL-2.0-or-later. Lásd: [LICENSE](LICENSE).
