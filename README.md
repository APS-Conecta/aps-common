# aps-common

Reglas de texto compartidas por las aplicaciones propias de APS Conecta: dialecto CSV, planillas Excel, familia fold/slug, orden de los textos en español, postura de rechazo, forma del error de cliente y nombre del mes (PHP + JS).

[![Estado de CI](https://github.com/APS-Conecta/aps-common/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/APS-Conecta/aps-common/actions/workflows/ci.yml)
[![Licencia AGPL-3.0-or-later](https://img.shields.io/badge/licencia-AGPL--3.0--or--later-blue)](LICENSE)

## Qué hace

- Fija el dialecto CSV de es-CL en `src/Csv.php`: la marca de orden de bytes de las exportaciones (`Csv::BOM`), la lectura como Windows-1252 de lo que no es UTF-8 válido, el separador `;` o `,` según cuál aparece más en la primera línea y el apóstrofo inicial en la celda que empieza con `=`, `+`, `-`, `@`, tabulación o retorno de carro.
- Lee la primera hoja de una planilla Excel (`.xlsx`) como filas de celdas y escribe filas de celdas como planilla (`XlsxReader::rows()` y `XlsxWriter::write()`), con las extensiones `zip`, `dom` y `xmlreader` de PHP y sin biblioteca de hojas de cálculo. `XlsxReader::typedRows()` da las mismas filas con el texto y el tipo de cada celda: número, booleano, error (con su código, como `#N/A`), texto o en blanco. Una celda dada como `int` o `float` se escribe como número; un `string` queda como texto, aunque parezca un número o una fórmula. `XlsxReader` rechaza con una frase (`InvalidXlsxException`) el archivo que no es una planilla, el que descomprimido pasa de 20 MB y el que pasa de un millón de celdas.
- Pliega el texto para compararlo, sin marcas combinantes y en minúsculas (`Text::fold()` en PHP y `fold` en `js/filters.js`), y deriva de una etiqueta su slug: las letras de la `a` a la `z` y los dígitos del `0` al `9` del plegado, un `_` por cada tramo de otros caracteres entre ellos y 64 caracteres como máximo (`Text::slugFor()`). `js/fold-corpus.json` fija las mismas respuestas para ambas mitades.
- Ordena los textos como los lee una persona en español: `compareText` en `js/filters.js` compara dos textos — «Ñuñoa» después de «Norte», «Sector 2» antes de «Sector 10» — tratando como iguales los acentos y las mayúsculas, como `fold`, pero con la «ñ» como letra propia: «nunoa» queda antes de «Ñuñoa» aunque `fold` los iguale; un solo collator construido al cargar el módulo, nunca uno por comparación.
- Define la postura de rechazo: `Refusal`, la interfaz que marca una excepción como rechazo; `Refuses`, el trait que mezclan los controladores de las aplicaciones, que responde 422 con el mensaje de la excepción, para que la persona sepa qué corregir, y 404 cuando el registro no existe; y `RefusesOcs`, el mismo 422 dentro del sobre OCS, para los controladores OCS.
- Da al cliente una sola forma del error en `js/api.js`: `messageFrom` devuelve la frase del servidor o un texto de respaldo, y `loggers` escribe en la consola una etiqueta, el mensaje y el estado HTTP, nunca el objeto del error.
- Nombra el mes que la persona lee en `js/dates.js`: `monthName` convierte un mes `'YYYY-MM'` en «julio de 2026», en español sea cual sea la configuración regional de la sesión, y en `''` cuando el valor no es un mes; `MONTHS` es la tabla de los doce nombres.
- Muestra que una aplicación está cargando: `StartupScreen`, en PHP, es la pantalla de inicio, con el indicador de carga de Nextcloud centrado y, si la aplicación no parte en 20 segundos, una línea que lo dice; `Spinner`, en `js/spinner.js`, es el indicador de las esperas dentro de la aplicación y del botón ocupado. Más abajo está [cómo se usan](#pantalla-de-inicio-e-indicador-de-carga).
- Es una biblioteca de Composer, no una aplicación: no tiene `appinfo`, rutas ni base de datos, solo los traits `Refuses` y `RefusesOcs` dependen de clases OCP y la batería de pruebas del paquete no los carga.

### Pantalla de inicio e indicador de carga

La pantalla de inicio va en la plantilla, dentro del punto de montaje, con el nombre de la aplicación que la persona ve. Vue la quita al partir:

```php
<div id="farmacia"><?php print_unescaped(\APS\Common\StartupScreen::html('Farmacia')); ?></div>
```

Una espera en una vista es el indicador solo. `label` es lo que dice el lector de pantalla; sin él dice «Cargando…»:

```vue
<Spinner v-if="loading" label="Cargando las calles…" />
```

Un botón ocupado queda deshabilitado, con el indicador como ícono y su texto de siempre:

```vue
<NcButton :disabled="saving" @click="save">
	<template v-if="saving" #icon>
		<Spinner in-button />
	</template>
	Guardar
</NcButton>
```

`Spinner` se importa de `src/aps/spinner.js`: `import { Spinner } from './aps/spinner.js'`. Es JavaScript sin `.vue` y usa el `vue` y el `@nextcloud/vue` de la aplicación que lo copia.

## Estructura

```text
.githooks/              hook local que bloquea archivos secretos en un commit
.github/                flujos de CI: las pruebas de PHP y de JavaScript, y la comprobación de las reglas de agentes
docs/                   decisión de la distribución (ADR) y guías para agentes, en inglés
js/                     mitad JavaScript: plegado, orden de los textos, forma del error, nombres de mes, indicador de carga y corpus de conformidad
src/                    mitad PHP: Csv, Text, XlsxReader, XlsxWriter, InvalidXlsxException, Refusal, Refuses, RefusesOcs y StartupScreen
stub/                   interfaz vacía OC\Hooks\Emitter que las aplicaciones copian a sus pruebas
tests/                  pruebas de PHPUnit de la mitad PHP
AGENTS.md               reglas del repositorio para agentes de IA, en inglés
CHANGELOG.md            registro de cambios, en inglés
CONTEXT.md              vocabulario del dominio, en inglés
Dockerfile.test         imagen de PHP 8.1 en la que corren las pruebas y el estilo de PHP y de shell
Makefile                objetivos test, style y format
composer.json           paquete aps/common, su piso de PHP y su autocargador PSR-4
package.json            ESLint con la configuración de Nextcloud y lo que usa la prueba del indicador de carga
```

## Requisitos

- PHP 8.1 o posterior con las extensiones `dom`, `xmlreader` y `zip`: el `require` de `composer.json`, que además fija `config.platform.php` en 8.1 porque territorio lo fija ahí.
- Para desarrollar: Git, GNU Make, Docker, y Node.js 22 con npm, la versión que usa `.github/workflows/ci.yml`. PHPUnit, PHP-CS-Fixer y ShellCheck corren en la imagen de `Dockerfile.test`, `php:8.1-cli` con las extensiones `intl` y `zip`; `composer.lock` y `package-lock.json` fijan las versiones de las herramientas de desarrollo.

## Inicio rápido de desarrollo

1. Clonar el repositorio en la misma carpeta que las aplicaciones que lo copian, que lo buscan en `../aps-common`: `git clone https://github.com/APS-Conecta/aps-common.git`.
2. Entrar en el clon y activar el hook que bloquea archivos secretos: `cd aps-common && git config core.hooksPath .githooks`.
3. Instalar las dependencias de JavaScript que usan ESLint y las pruebas: `npm ci`.
4. Revisar el estilo de código de JavaScript, PHP y shell, y ejecutar las pruebas de PHP en el contenedor, sin Nextcloud: `make test`.
5. Ejecutar las pruebas de la mitad JavaScript: `node --test js/*.test.js`.
6. Aplicar las correcciones de estilo que las herramientas hacen solas: `make format`.

## Publicación de versiones

aps-common no publica versiones en Packagist ni crea etiquetas: la distribución es el subárbol versionado dentro de cada aplicación que lo consume ([ADR 0001](docs/adr/0001-committed-subtree-is-the-distribution.md)). Una aplicación que copia la mitad PHP declara un repositorio de Composer de tipo `path` que apunta a `../aps-common`, un `require` de `aps/common` y un cargador PSR-4 para `APS\Common\` en su `Application.php`, y versiona `vendor/aps/common/src`, pero no `vendor/autoload.php`. Toda aplicación que lo consume versiona la mitad JavaScript en `src/aps/`.

Un cambio llega a las aplicaciones así:

1. Fusionar el cambio en `main` por pull request.
2. En el clon de cada aplicación que lo consume, actualizar el clon hermano y copiar el paquete:

   ```bash
   git -C ../aps-common pull
   make aps-sync
   ```

3. Versionar en un commit los archivos que `git status --short` lista y comprobar que la copia versionada es igual al paquete: `make aps-drift`.
4. Fusionar el cambio de la aplicación por pull request.

Entre los pasos 1 y 4, cualquier cambio en los archivos que copia `aps-sync` deja en rojo la compuerta `aps-drift` de la CI de cada aplicación que la ejecuta, que clona `main` de aps-common. «Consumer fence», en [`CONTEXT.md`](CONTEXT.md), nombra las aplicaciones.

## Documentación

- [Referencia para desarrollo](https://aps-conecta.github.io/documentation/desarrollo/aps-common.html): las cuatro superficies, el contrato de rechazo, la distribución y el cerco de los consumidores.
- [Desarrollo de aplicaciones](https://aps-conecta.github.io/documentation/desarrollo/desarrollo-de-aplicaciones.html): cómo se arma una aplicación propia, con aps-common entre sus piezas.

## Licencia

AGPL-3.0-or-later ([`LICENSE`](LICENSE)); los avisos de la organización están en el [aviso legal](https://aps-conecta.github.io/documentation/aviso.html). El paquete no trae dependencias de ejecución: usa PHP y sus extensiones y, en `js/spinner.js`, el `vue` y el `@nextcloud/vue` de la aplicación, así que no hay avisos de terceros que atribuir.
