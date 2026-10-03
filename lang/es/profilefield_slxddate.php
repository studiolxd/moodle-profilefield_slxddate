<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Cadenas en español del campo de perfil Fecha (día/mes/año).
 *
 * @package    profilefield_slxddate
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['day'] = 'Día';
$string['endyearoffset'] = 'Último año (respecto al año actual)';
$string['endyearoffset_help'] = 'Último año que se muestra, contado desde el año actual. Usa un número negativo para fijar una edad mínima (por ejemplo, -14 para una fecha de nacimiento), 0 para el año actual o un número positivo para permitir fechas futuras.';
$string['incompletedate'] = 'Selecciona el día, el mes y el año, o deja los tres vacíos.';
$string['invaliddate'] = 'Esta fecha no es válida.';
$string['invalidminimumage'] = 'La edad mínima debe ser un número entero entre 0 y 120.';
$string['invalidyearrange'] = 'El primer año debe estar entre 1800 y el último año.';
$string['minage'] = 'Debes tener al menos {$a} años.';
$string['minimumage'] = 'Edad mínima (años)';
$string['minimumage_help'] = 'Edad mínima, en años, que exige la fecha indicada (por ejemplo, 14 para una fecha de nacimiento). Usa 0 para no exigir mínimo. Normalmente la lista de años debería llegar al año actual (último año con desplazamiento 0), para que las personas más jóvenes puedan elegir su fecha real y ver el mensaje de edad mínima.';
$string['month'] = 'Mes';
$string['notset'] = 'No indicada';
$string['pluginname'] = 'Fecha (día/mes/año)';
$string['privacy:metadata:profilefield_slxddate:data'] = 'Dato del usuario en el campo de perfil Fecha';
$string['privacy:metadata:profilefield_slxddate:dataformat'] = 'Formato del dato del usuario en el campo de perfil Fecha';
$string['privacy:metadata:profilefield_slxddate:fieldid'] = 'ID del campo de perfil';
$string['privacy:metadata:profilefield_slxddate:tableexplanation'] = 'Datos de perfil adicionales';
$string['privacy:metadata:profilefield_slxddate:userid'] = 'ID del usuario cuyos datos guarda el campo de perfil Fecha';
$string['startyear'] = 'Primer año';
$string['year'] = 'Año';
$string['yearorder'] = 'Orden de los años';
$string['yearorderasc'] = 'Del más antiguo al más reciente';
$string['yearorderdesc'] = 'Del más reciente al más antiguo';
