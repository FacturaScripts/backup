<?php
/**
 * This file is part of Backup plugin for FacturaScripts
 * Copyright (C) 2025-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\Backup;

use FacturaScripts\Core\Model\CronJob;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Template\CronClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Lib\BackupFile;
use FacturaScripts\Dinamic\Lib\BackupSQL;

class Cron extends CronClass
{
    const JOB_NAME = 'monthly-backup';

    public function run(): void
    {
        // si está activado el plugin SpaceInstance o CityInstance, no hacemos backup automático
        if (Plugins::isEnabled('SpaceInstance') || Plugins::isEnabled('CityInstance')) {
            return;
        }

        $frequency = Tools::settings('backup', 'frequency', '1 week');
        $dayOfWeek = Tools::settings('backup', 'weekly_day', 1);
        $dayOfMonth = Tools::settings('backup', 'monthly_day', 1);
        $hour = Tools::settings('backup', 'hour', 3);

        $job = $this->job(self::JOB_NAME);

        if ($frequency === '1 month') {
            $this->scheduleMonthlyJob($job, (int)$dayOfMonth, (int)$hour, time());
        } elseif ($frequency === '1 week') {
            switch ($dayOfWeek) {
                case 1:
                    $job->everyMondayAt($hour);
                    break;

                case 2:
                    $job->everyTuesdayAt($hour);
                    break;

                case 3:
                    $job->everyWednesdayAt($hour);
                    break;

                case 4:
                    $job->everyThursdayAt($hour);
                    break;

                case 5:
                    $job->everyFridayAt($hour);
                    break;

                case 6:
                    $job->everySaturdayAt($hour);
                    break;

                case 7:
                    $job->everySundayAt($hour);
                    break;

                default:
                    $job->everyMondayAt($hour);
            }
        } elseif ($frequency === '1 day') {
            $job->everyDayAt($hour);
        } else {
            // selección no válida
            return;
        }

        $job->run(function () {
            // si la copia nueva falla, no borramos las antiguas: podrían ser las únicas válidas
            if ($this->createBackup()) {
                $this->applyBackupLimit();
            }
        });
    }

    /**
     * Borra las copias más antiguas que superan el máximo configurado, por separado para los .sql y los .zip.
     */
    protected function applyBackupLimit(): void
    {
        $limit = (int) Tools::settings('backup', 'max_backups', 0);
        if ($limit <= 0) {
            return;
        }

        $folder = Tools::folder('MyFiles', 'Backups');
        $files = is_dir($folder) ? scandir($folder) : [];

        foreach (['sql', 'zip'] as $ext) {
            $byExt = [];
            foreach ($files as $file) {
                if (str_ends_with($file, '.' . $ext)) {
                    $byExt[] = $file;
                }
            }

            rsort($byExt); // más recientes primero (nombre = fecha)
            $toDelete = array_slice($byExt, $limit);

            foreach ($toDelete as $filename) {
                $path = $folder . DIRECTORY_SEPARATOR . $filename;
                if (file_exists($path)) {
                    unlink($path);
                    Tools::log(self::JOB_NAME)->info('backup-deleted', ['%file%' => $filename]);
                }
            }
        }
    }

    /**
     * Crea la copia de la base de datos y, si va bien, la de los archivos.
     *
     * @return bool true si se han creado las dos copias.
     */
    protected function createBackup(): bool
    {
        if (false === BackupSQL::generate(self::JOB_NAME)) {
            Tools::log(self::JOB_NAME)->error('backup-sql-error');
            return false;
        }

        if (false === BackupFile::generate(self::JOB_NAME)) {
            Tools::log(self::JOB_NAME)->error('backup-zip-error');
            return false;
        }

        Tools::log(self::JOB_NAME)->info('backup-created');
        return true;
    }

    /**
     * Programa el trabajo una vez al mes. Si el mes no tiene el día elegido (29, 30 o 31), usa su último día.
     * No basta con CronJob::everyDay(), que en esos meses pasa la fecha al mes siguiente y repite la copia.
     *
     * @param CronJob $job Trabajo que se programa.
     * @param int $day Día del mes (1 a 31).
     * @param int $hour Hora del día (0 a 23).
     * @param int $now Marca de tiempo actual.
     */
    protected function scheduleMonthlyJob(CronJob $job, int $day, int $hour, int $now): void
    {
        $day = max(1, $day);
        $dayThisMonth = min($day, (int)date('t', $now));
        if ($now >= mktime($hour, 0, 0, (int)date('n', $now), $dayThisMonth, (int)date('Y', $now))) {
            $job->everyDay($dayThisMonth, $hour);
            return;
        }

        // todavía no toca la de este mes: comprobamos si falta la del mes anterior
        $lastMonth = mktime(0, 0, 0, (int)date('n', $now) - 1, 1, (int)date('Y', $now));
        $dayLastMonth = min($day, (int)date('t', $lastMonth));
        $previous = mktime($hour, 0, 0, (int)date('n', $lastMonth), $dayLastMonth, (int)date('Y', $lastMonth));
        if (empty($job->date) || strtotime($job->date) < $previous) {
            // está pendiente desde el mes pasado, así que la hacemos hoy
            $job->everyDayAt(0);
        }
    }
}