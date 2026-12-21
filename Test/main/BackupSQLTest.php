<?php
/**
 * This file is part of Backup plugin for FacturaScripts
 * Copyright (C) 2026 Carlos Garcia Gomez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Cache;
use FacturaScripts\Core\Kernel;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Pais;
use FacturaScripts\Plugins\Backup\Lib\BackupSQL;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PDO;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
final class BackupSQLTest extends TestCase
{
    use LogErrorsTrait;

    /** @var array<string> */
    private array $filesBeforeTest = [];

    /**
     * Test de ida y vuelta de copia + restauración propias (BackupSQL::generate / restore).
     *
     * ATENCIÓN: este test es destructivo. Replica el flujo real del controlador
     * (elimina todas las tablas y restaura la copia), por lo que la base de datos
     * de pruebas se sustituye por el contenido de la copia recién generada.
     *
     * Comprueba dos cosas en un solo ciclo:
     *  - un dato añadido DESPUÉS de la copia desaparece tras restaurar
     *  - un dato presente en la copia con caracteres "difíciles" (comillas, punto y
     *    coma, saltos de línea, barra invertida, acentos) sobrevive intacto (valida el escapado)
     */
    public function testBackupAndRestoreRoundTrip(): void
    {
        if (Tools::config('db_type') !== 'mysql') {
            $this->markTestSkipped('La copia/restauración SQL solo se valida aquí con MySQL');
        }

        $database = new DataBase();

        // creamos un país que SÍ estará en la copia y le ponemos un valor con caracteres
        // especiales mediante SQL crudo (para no pasar por la sanitización del modelo)
        $keptCode = 'BKK' . strtoupper(substr(md5(uniqid('', true)), 0, 9));
        $keptCountry = new Pais();
        $keptCountry->codpais = $keptCode;
        $keptCountry->nombre = 'temp';
        $this->assertTrue($keptCountry->save(), 'No se pudo crear el país conservado');

        $tricky = "O'Hara; a\n\"b\" \\ áé 50% fin";
        $database->exec("UPDATE paises SET nombre = '" . $database->escapeString($tricky)
            . "' WHERE codpais = '" . $database->escapeString($keptCode) . "'");

        // 1. generamos la copia (incluye el país conservado con el valor difícil)
        $this->assertTrue(BackupSQL::generate('test'), 'No se pudo generar el backup SQL');

        // localizamos el archivo .sql recién creado
        $folder = Tools::folder('MyFiles', 'Backups');
        $filesAfter = glob($folder . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        $newFiles = array_diff($filesAfter, $this->filesBeforeTest);
        $this->assertNotEmpty($newFiles, 'No se ha creado ningún archivo .sql');
        $sqlFile = reset($newFiles);

        // 2. añadimos a la base de datos un dato que NO está en la copia
        $codpais = 'BK' . strtoupper(substr(md5(uniqid('', true)), 0, 10));
        $pais = new Pais();
        $pais->codpais = $codpais;
        $pais->nombre = 'Backup Restore Test';
        $this->assertTrue($pais->save(), 'No se pudo crear el país marcador');

        // 3. restauramos la copia replicando el flujo del controlador (drop all + restore)
        $database->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($database->getTables() as $table) {
            $database->exec('DROP TABLE ' . $table);
        }
        $database->close();

        $restore = false;
        try {
            $db = new PDO('mysql:host=' . Tools::config('db_host') . ';port=' . Tools::config('db_port') . ';dbname=' . Tools::config('db_name'), Tools::config('db_user'), Tools::config('db_pass'));
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $restore = BackupSQL::restore($db, $sqlFile);
        } catch (Throwable $e) {
            $restore = $e->getMessage();
        } finally {
            // reconectamos siempre para no dejar la base de datos sin conexión
            $database->connect();
            Cache::clear();
        }

        $this->assertTrue($restore, 'La restauración no finalizó correctamente: ' . (is_string($restore) ? $restore : ''));

        // 4. el dato añadido tras la copia ha desaparecido
        $after = new Pais();
        $this->assertFalse($after->loadFromCode($codpais), 'El país marcador debería haber desaparecido tras restaurar la copia');

        // 5. el dato presente en la copia sobrevive con el valor EXACTO (escapado correcto)
        $kept = new Pais();
        $this->assertTrue($kept->loadFromCode($keptCode), 'El país conservado debería existir tras restaurar');
        $this->assertSame($tricky, $kept->nombre, 'El valor con caracteres especiales no se conservó intacto en la copia/restauración');
    }

    /**
     * Regresión: fixSqlFile() solo debe añadir ROW_FORMAT=DYNAMIC a la línea de opciones de
     * tabla (empieza por ')'), nunca a una línea de datos que contenga "ENGINE=InnoDB" embebido
     * (p. ej. un INSERT con SQL guardado dentro de un valor). Esto rompía copias antiguas.
     */
    public function testFixSqlFileOnlyAddsRowFormatToTableOptions(): void
    {
        $src = Tools::folder('MyFiles', 'backup_fixtest_' . uniqid('', true) . '.sql');

        // línea de datos con SQL embebido que contiene "ENGINE=InnoDB" (no debe modificarse)
        $dataLine = "('database', '{\"sql\":\"CREATE TABLE x (id int) ENGINE=InnoDB\"}');";
        $content = "CREATE TABLE `x` (\n"
            . "  `id` int(11) NOT NULL\n"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n"
            . "INSERT INTO `y` (`k`, `v`) VALUES\n"
            . $dataLine . "\n";
        file_put_contents($src, $content);

        $out = BackupSQL::fixSqlFile($src);
        $this->assertNotEmpty($out, 'fixSqlFile no devolvió ruta');
        $result = file_get_contents($out);

        // la línea de opciones de tabla recibe ROW_FORMAT=DYNAMIC
        $this->assertStringContainsString('COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;', $result);

        // la línea de datos con "ENGINE=InnoDB" embebido se conserva intacta
        $this->assertStringContainsString($dataLine, $result);

        // ROW_FORMAT=DYNAMIC debe aparecer una sola vez (solo en la tabla, no en los datos)
        $this->assertSame(1, substr_count($result, 'ROW_FORMAT=DYNAMIC'), 'ROW_FORMAT solo debe añadirse a la línea de opciones de tabla');

        @unlink($src);
        if ($out !== $src) {
            @unlink($out);
        }
    }

    public function testGenerateCreatesBackupsFolder(): void
    {
        if (Tools::config('db_type') !== 'mysql') {
            $this->markTestSkipped('BackupSQL solo funciona con MySQL');
        }

        BackupSQL::generate('test');

        $folder = Tools::folder('MyFiles', 'Backups');
        $this->assertDirectoryExists($folder, 'La carpeta MyFiles/Backups no existe tras ejecutar generate()');
    }

    public function testGenerateCreatesFile(): void
    {
        if (Tools::config('db_type') !== 'mysql') {
            $this->markTestSkipped('BackupSQL solo funciona con MySQL');
        }

        $result = BackupSQL::generate('test');
        $this->assertTrue($result);

        // verificamos que se ha creado un archivo .sql nuevo
        $folder = Tools::folder('MyFiles', 'Backups');
        $filesAfter = glob($folder . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        $newFiles = array_diff($filesAfter, $this->filesBeforeTest);

        $this->assertNotEmpty($newFiles, 'No se ha creado ningún archivo .sql');

        // tomamos el primero nuevo
        $newFile = reset($newFiles);

        // verificamos que sigue el patrón de nombre YYYY-MM-DD_HH-MM-SS.sql
        $this->assertMatchesRegularExpression(
            '/\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.sql$/',
            basename($newFile),
            'El nombre del archivo .sql no sigue el formato esperado YYYY-MM-DD_HH-MM-SS.sql'
        );

        // verificamos que el archivo no está vacío
        $this->assertGreaterThan(0, filesize($newFile), 'El archivo .sql generado está vacío');
    }

    public function testGenerateReturnsTrueOnPostgreSQL(): void
    {
        if (Tools::config('db_type') !== 'postgresql') {
            $this->markTestSkipped('Test solo aplica con PostgreSQL');
        }

        $result = BackupSQL::generate('test');
        $this->assertTrue($result, 'BackupSQL ahora soporta PostgreSQL y debe generar la copia');
    }

    public function testGenerateWritesCoreAndPluginVersions(): void
    {
        $this->assertTrue(BackupSQL::generate('test'));

        $folder = Tools::folder('MyFiles', 'Backups');
        $newFiles = array_diff(glob($folder . DIRECTORY_SEPARATOR . '*.sql') ?: [], $this->filesBeforeTest);
        $this->assertNotEmpty($newFiles, 'No se ha creado ningún archivo .sql');
        $header = implode('', array_slice(file(reset($newFiles)), 0, 8));

        $plugins = [];
        foreach (Plugins::list(true) as $plugin) {
            if ($plugin->enabled) {
                $plugins[] = $plugin->name . ' ' . $plugin->version;
            }
        }
        $this->assertContains('Backup ' . Plugins::get('Backup')->version, $plugins);
        $this->assertStringContainsString("-- Core: " . Kernel::version() . "\n", $header);
        $this->assertStringContainsString("-- Plugins: " . implode(', ', $plugins) . "\n", $header);
    }

    protected function setUp(): void
    {
        // capturamos los archivos .sql existentes antes de cada test
        $folder = Tools::folder('MyFiles', 'Backups');
        if (is_dir($folder)) {
            $this->filesBeforeTest = glob($folder . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        }
    }

    protected function tearDown(): void
    {
        // eliminamos los archivos .sql creados durante el test
        $folder = Tools::folder('MyFiles', 'Backups');
        if (is_dir($folder)) {
            $filesAfter = glob($folder . DIRECTORY_SEPARATOR . '*.sql') ?: [];
            $newFiles = array_diff($filesAfter, $this->filesBeforeTest);
            foreach ($newFiles as $file) {
                unlink($file);
            }
        }

        $this->logErrors();
    }
}
