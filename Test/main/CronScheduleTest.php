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

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\CronJob;
use FacturaScripts\Plugins\Backup\Cron;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Comprueba cuándo se hacen las copias mensuales y que el límite no borra nada si la copia nueva falla.
 */
final class CronScheduleTest extends TestCase
{
    use LogErrorsTrait;

    /**
     * Una copia que falla no debe borrar las antiguas; una que va bien aplica el límite.
     */
    public function testLimitOnlyAppliesWhenBackupWorks(): void
    {
        foreach ([false => 0, true => 1] as $result => $expected) {
            $this->deleteJob();
            Tools::settingsSet('backup', 'frequency', '1 day');
            Tools::settingsSet('backup', 'hour', 0);

            $cron = new class ('Backup', (bool)$result) extends Cron {
                /** @var int Veces que se ha creado la copia. */
                public int $created = 0;

                /** @var int Veces que se ha aplicado el límite. */
                public int $limited = 0;

                /** @var bool Resultado simulado de la copia. */
                private bool $result;

                public function __construct(string $pluginName, bool $result)
                {
                    parent::__construct($pluginName);
                    $this->result = $result;
                }

                protected function applyBackupLimit(): void
                {
                    $this->limited++;
                }

                protected function createBackup(): bool
                {
                    $this->created++;
                    return $this->result;
                }
            };
            $cron->run();

            $this->assertSame(1, $cron->created);
            $this->assertSame($expected, $cron->limited);
        }

        $this->deleteJob();
    }

    /**
     * El día 31 pasa al último día en los meses más cortos, sin saltarse ni repetir ninguno.
     */
    public function testMonthlyDay31RunsOnLastDay(): void
    {
        $this->assertSame([
            '2026-10-31', '2026-11-30', '2026-12-31', '2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30',
        ], $this->simulate(31, '2026-10-02', '2027-05-30', '2026-09-30 03:00:00'));
    }

    /**
     * Los días 29 y 30 solo cambian en febrero, y el 29 se respeta en los años bisiestos.
     */
    public function testMonthlyDays29And30InFebruary(): void
    {
        $this->assertSame(
            ['2027-01-30', '2027-02-28', '2027-03-30'],
            $this->simulate(30, '2027-01-02', '2027-04-29', '2026-12-30 03:00:00')
        );
        $this->assertSame(
            ['2028-01-29', '2028-02-29', '2028-03-29'],
            $this->simulate(29, '2028-01-02', '2028-04-28', '2027-12-29 03:00:00')
        );
    }

    /**
     * Si el cron estaba parado el día de la copia, se hace en cuanto vuelve y no se repite.
     */
    public function testMonthlyRecoversMissedBackup(): void
    {
        $this->assertSame(
            ['2027-03-05', '2027-03-31'],
            $this->simulate(31, '2027-03-05', '2027-04-29', '2027-01-31 03:00:00')
        );
    }

    /**
     * Un día que tienen todos los meses se respeta tal cual.
     */
    public function testMonthlyRegularDay(): void
    {
        $this->assertSame(
            ['2027-01-05', '2027-02-05', '2027-03-05'],
            $this->simulate(5, '2027-01-02', '2027-04-04', '2026-12-05 03:00:00')
        );
    }

    /**
     * Borra el trabajo de la base de datos de pruebas, para que se pueda ejecutar de nuevo.
     */
    private function deleteJob(): void
    {
        foreach (CronJob::all() as $job) {
            if ($job->jobname === Cron::JOB_NAME) {
                $job->delete();
            }
        }
    }

    /**
     * Simula el cron cada hora y devuelve los días en los que se haría la copia, programada a las 3:00.
     *
     * @param int $day Día del mes configurado.
     * @param string $from Primer día simulado.
     * @param string $to Último día simulado.
     * @param string $last Fecha y hora de la copia anterior.
     *
     * @return string[]
     */
    private function simulate(int $day, string $from, string $to, string $last): array
    {
        $method = new ReflectionMethod(Cron::class, 'scheduleMonthlyJob');
        $method->setAccessible(true);

        $runs = [];
        $end = strtotime($to . ' 23:30:00');
        for ($now = strtotime($from . ' 00:30:00'); $now <= $end; $now += 3600) {
            $job = new CronJob();
            $job->jobname = Cron::JOB_NAME;
            $job->pluginname = 'Backup';
            $job->date = $last;
            $job->setMockDateTime(date('Y-m-d H:i:s', $now));

            $method->invoke(new Cron('Backup'), $job, $day, 3, $now);
            if ($job->isReady()) {
                $last = date('Y-m-d H:i:s', $now);
                $runs[] = date('Y-m-d', $now);
            }
        }

        return $runs;
    }

    protected function tearDown(): void
    {
        Tools::settingsClear();
        $this->logErrors();
    }
}
