# aps-common

Reglas compartidas por las aplicaciones propias de APS Conecta, enunciadas una sola vez: el dialecto CSV (`Csv`), la familia de plegado y slugs (`Text` y su mitad JS en `js/`), la postura de rechazo (`Refusal`/`Refuses`), la única forma del error en el cliente (`js/api.js`) y la regla de tema que el lint de cada aplicación lee (`eslint/theme.mjs`).

## Qué es

Una biblioteca de Composer, no una aplicación: no tiene `appinfo`, rutas ni base de datos, y no depende de ninguna clase OCP salvo un trait deliberadamente ligado a OCP, que la batería de pruebas del propio paquete nunca carga. Todo lo que las aplicaciones copian es idéntico byte a byte por doctrina: código que dos aplicaciones, de otro modo, copiarían y adaptarían hasta que las copias divergieran. La regla de tema es herramienta de desarrollo y no se copia: el lint de cada aplicación la lee desde la copia hermana de este repositorio ([ADR 0002](https://github.com/APS-Conecta/aps-common/blob/main/docs/adr/0002-dev-tooling-is-read-from-the-clone.md)).

Una regla pertenece aquí cuando dos o más aplicaciones deben coincidir en su comportamiento y una divergencia rompe en silencio búsquedas o viajes de ida y vuelta: el dialecto CSV de es-CL, el plegado de acentos, los slugs, la neutralización de fórmulas y la forma del mensaje de error. Las formas propias de cada aplicación no se mueven: la exportación con pérdida de territorio y la planilla de ida y vuelta de farmacia son distintas a propósito.

## Documentación

La explicación completa —las cuatro superficies, el contrato de rechazo, la distribución y el cerco— vive en el sitio de documentación, en [aps-common](https://aps-conecta.github.io/documentation/desarrollo/aps-common.html). Dentro de este repositorio quedan solo los documentos que viajan con el código:

- [`CONTEXT.md`](CONTEXT.md): el vocabulario (las cuatro superficies, la regla de tema y los términos de la doctrina), en inglés.
- [`docs/adr/0001-committed-subtree-is-the-distribution.md`](docs/adr/0001-committed-subtree-is-the-distribution.md): por qué el subárbol versionado, y no una publicación, es la distribución.
- [`docs/adr/0002-dev-tooling-is-read-from-the-clone.md`](docs/adr/0002-dev-tooling-is-read-from-the-clone.md): por qué la herramienta de desarrollo se lee desde la copia hermana y no se copia.
- [`src/`](src/) y [`js/`](js/): la API pública. El código fuente es la API; las firmas no se repiten en ningún documento.
- [`eslint/theme.mjs`](eslint/theme.mjs): la regla de tema `aps-common/theme-only`; sus autopruebas, en [`eslint/theme.test.mjs`](eslint/theme.test.mjs), dicen qué marca y qué deja pasar.
- [`CHANGELOG.md`](CHANGELOG.md): qué cambió y cuándo.

Los números de ADR son direcciones: una decisión nunca se elimina, y la que la reemplaza la enlaza hacia adelante.

## Estado

Estable, y copiado por seis aplicaciones propias con su objetivo `aps-sync`: `recursos-humanos`, `estadistica`, `totem`, `territorio` y `farmacia` copian las cuatro superficies en sus subárboles versionados, y `epidemiologia` copia solo la mitad JS (`src/aps/`). Lo que hay aquí está terminado y verificado; nada es especulativo. Es la primera dependencia de Composer en tiempo de ejecución de la organización, y se distribuye por subárbol versionado, no por una publicación en Packagist.

Un cambio incompatible tiene exactamente ese alcance: las compuertas `aps-drift` de recursos-humanos, estadistica, totem, territorio y farmacia se ponen en rojo hasta que cada una vuelve a sincronizar y confirma (la integración continua de epidemiologia no tiene paso de deriva). Ese es el cerco: el paquete no puede avanzar sin que avancen sus consumidores.

La regla de tema no pasa por ese cerco: un cambio en ella puede poner en rojo el lint de cada aplicación que la lee desde la copia hermana, sin que ninguna compuerta `aps-drift` se mueva, así que el CHANGELOG lo marca como incompatible.

## Inicio rápido de desarrollo

1. Clonar el repositorio como hermano de las copias de trabajo de las aplicaciones: sus objetivos de sincronización resuelven el paquete en `../aps-common`.
2. Verificar la batería propia en verde con el objetivo `test` del Makefile (un contenedor PHP básico, igual que las aplicaciones; no requiere Nextcloud). La mitad JS y la regla de tema se prueban en el trabajo «JS tests» de [`.github/workflows/ci.yml`](https://github.com/APS-Conecta/aps-common/blob/main/.github/workflows/ci.yml): el corpus de conformidad de la mitad JS, que comparten las baterías vitest de las aplicaciones, y las autopruebas de la regla de tema, que leen ESLint de las dependencias de desarrollo fijadas en `package-lock.json`. La integración continua ejecuta ambos trabajos en cada pull request.

Para consumirlo desde una aplicación: un repositorio de tipo ruta de Composer que apunte a la copia hermana, un `require` de `aps/common`, y el subárbol `vendor/aps/common/src` confirmado en la aplicación (justificación en el [ADR 0001](https://github.com/APS-Conecta/aps-common/blob/main/docs/adr/0001-committed-subtree-is-the-distribution.md)). `vendor/autoload.php` no se confirma: el `Application.php` de cada aplicación registra un pequeño cargador PSR-4 para `APS\Common\`. El piso es PHP `^8.1`, porque territorio fija `config.platform.php 8.1` y un piso mayor haría el paquete no instalable allí.

Tras editar el paquete, ejecutar el objetivo `aps-sync` de cada aplicación (copia `src/` a `vendor/aps/common/src/`, el stub a `tests/stubs/` y `js/` a `src/aps/`) y luego su objetivo `aps-drift`, que prueba que el subárbol confirmado es igual al paquete. `aps-sync` no copia `eslint/`.

Para leer la regla de tema desde una aplicación, su `eslint.config.mjs` importa la configuración desde la copia hermana y la pone en el arreglo que exporta (justificación en el [ADR 0002](https://github.com/APS-Conecta/aps-common/blob/main/docs/adr/0002-dev-tooling-is-read-from-the-clone.md)):

```js
import theme from '../aps-common/eslint/theme.mjs'
```

La configuración activa la regla `aps-common/theme-only` en `src/**/*.{js,vue}`. El módulo no importa nada de npm, porque la copia hermana no tiene `node_modules`: ESLint y el parser de Vue son los de la aplicación. El trabajo que corre el lint de la aplicación debe clonar aps-common en `../aps-common` antes de ESLint.

## Licencia

AGPL-3.0-or-later (ADR-0010 de gestion): la obligación viene de lo que enlazan las aplicaciones, no de una elección de este paquete. No tiene dependencias de ejecución más allá de PHP ^8.1, así que no hay avisos de terceros que atribuir; sus dependencias de desarrollo (`package.json`: ESLint y vue-eslint-parser, ambas MIT) solo corren las autopruebas de la regla de tema y ninguna aplicación las recibe; los avisos y licencias de la organización viven en [Aviso y licencias](https://aps-conecta.github.io/documentation/aviso.html).
