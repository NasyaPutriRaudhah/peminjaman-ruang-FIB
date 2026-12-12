<?php
namespace MRBS;

use MRBS\Form\ElementInputSubmit;
use MRBS\Form\ElementSelect;
use MRBS\Form\Form;

require "defaultincludes.inc.php";
require_once "functions_table.inc";

$user = new User(session('id'));
$user->display_name = session('nama');
$user->email = session('username');
$user->level = 2;
$_SESSION['user'] = $user;


// Display the entry-type color key.
function get_color_key() : string
{
  global $booking_types;

  $html = '';

  // No point in showing the color key if we aren't using entry types.  (Note:  count()
  // returns 0 if its parameter is not set).
  if (isset($booking_types) && (count($booking_types) > 1))
  {
    $html .= "<div class=\"color_key js_hidden\">\n";

    foreach ($booking_types as $key)
    {
      $html .= "<div class=\"$key\">" . get_type_vocab($key) . "</div>\n";
    }

    $html .= "</div>\n";
  }

  return $html;
}


// generates some html that can be used to select which area should be
// displayed.
function make_area_select_html(string $view, int $year, int $month, int $day, int $current) : string
{
  global $multisite, $site;

  $out_html = '';

  $areas = get_area_names();

  // Only show the areas if there are more than one of them, otherwise
  // there's no point
  if (count($areas) > 1)
  {
    $page_date = format_iso_date($year, $month, $day);

    $form = new Form();

    $form->setAttributes(array('class'  => 'areaChangeForm',
                               'method' => 'get',
                               'action' => multisite(this_page())));

    $form->addHiddenInputs(array('view'      => $view,
                                 'page_date' => $page_date));

    if ($multisite && isset($site) && ($site !== ''))
    {
      $form->addHiddenInput('site', $site);
    }

    $select = new ElementSelect();
    $select->setAttributes(array('class'      => 'room_area_select',
                                 'name'       => 'area',
                                 'disabled'   => is_kiosk_mode(),
                                 'aria-label' => get_vocab('select_area'),
                                 'onchange'   => 'this.form.submit()'))
           ->addSelectOptions($areas, $current, true);
    $form->addElement($select);

    // Note:  the submit button will not be displayed if JavaScript is enabled
    $submit = new ElementInputSubmit();
    $submit->setAttributes(array('class' => 'js_none',
                                 'value' => get_vocab('change')));
    $form->addElement($submit);

    $out_html .= $form->toHTML();
  }

  return $out_html;
} // end make_area_select_html


function make_room_select_html (string $view, int $view_all, int $year, int $month, int $day, int $area, int $current) : string
{
  global $multisite, $site, $always_offer_view_all;

  $out_html = '';

  $rooms = get_room_names($area);
  $n_rooms = count($rooms);

  if ($n_rooms > 0)
  {
    $page_date = format_iso_date($year, $month, $day);
    $options = $rooms;

    // If we are in the week or month views and there is more than one room, then add the 'all'
    // option to the room select, which allows the user to display all rooms in the view.
    // And if we are viewing all the rooms then make sure the current room is negative.
    // (The room select uses a negative value of $room to signify that we want to view all
    // rooms in an area.   The absolute value of $room is the current room.)
    if (in_array($view, array('week', 'month')) && ($always_offer_view_all || ($n_rooms > 1)))
    {
      $all = -abs($current);
      if ($view_all)
      {
        $current = -abs($current);
      }
      $options = array($all => get_vocab('all')) + $options;
    }

    $form = new Form();

    $form->setAttributes(array('class'  => 'roomChangeForm',
                               'method' => 'get',
                               'action' => multisite(this_page())));

    $form->addHiddenInputs(array('view'      => $view,
                                 'view_all'  => 0,
                                 'page_date' => $page_date,
                                 'area'      => $area));

    if ($multisite && isset($site) && ($site !== ''))
    {
      $form->addHiddenInput('site', $site);
    }

    $select = new ElementSelect();
    $select->setAttributes(array('class'      => 'room_area_select',
                                 'name'       => 'room',
                                 'disabled'   => is_kiosk_mode(),
                                 'aria-label' => get_vocab('select_room'),
                                 'onchange'   => 'this.form.submit()'))
           ->addSelectOptions($options, $current, true);
    $form->addElement($select);

    // Note:  the submit button will not be displayed if JavaScript is enabled
    $submit = new ElementInputSubmit();
    $submit->setAttributes(array('class' => 'js_none',
                                 'value' => get_vocab('change')));
    $form->addElement($submit);

    $out_html .= $form->toHTML();
  }

  return $out_html;
} // end make_room_select_html



// Gets the link to the next/previous day/week/month
function get_adjacent_link(string $view, int $view_all, int $year, int $month, int $day, int $area, int $room, bool $next=false) : string
{
  $date = new DateTime();
  $date->setDate($year, $month, $day);

  switch ($view)
  {
    case 'day':
      $modifier = ($next) ? '+1 day' : '-1 day';
      // find the next non-hidden day
      $i = 0;
      do {
        $i++;
        $date->modify($modifier);
      } while ($date->isHiddenDay() && ($i < DAYS_PER_WEEK)); // break the loop if all days are hidden
      break;
    case 'week':
      $modifier = ($next) ? '+1 week' : '-1 week';
      $date->modify($modifier);
      break;
    case 'month':
      $n = ($next) ? 1 : -1;
      $date->modifyMonthsNoOverflow($n);
      break;
    default:
      throw new \Exception("Unknown view '$view'");
      break;
  }

  $vars = array('view'      => $view,
                'view_all'  => $view_all,
                'page_date' => $date->getISODate(),
                'area'      => $area,
                'room'      => $room);

  return '?' . http_build_query($vars, '', '&');
}


// Gets the link for today
function get_today_link(string $view, int $view_all, int $area, int $room) : string
{
  // Don't include a date in order to make sure that the link will result in the current
  // day at the time it is clicked, not the time the page was loaded (which might have been
  // a few days ago.
  $vars = array('view'      => $view,
                'view_all'  => $view_all,
                'area'      => $area,
                'room'      => $room);

  return '?' . http_build_query($vars, '', '&');
}


function get_location_nav(string $view, int $view_all, int $year, int $month, int $day, int $area, int $room) : string
{
  $html = '';

  $html .= "<nav class=\"location js_hidden\">\n";  // JavaScript will show it
  $html .= make_area_select_html($view, $year, $month, $day, $area);

  if ($view !== 'day')
  {
    $html .= make_room_select_html($view, $view_all, $year, $month, $day, $area, $room);
  }

  $html .= "</nav>\n";

  return $html;
}


function get_view_nav(string $current_view, int $view_all, int $year, int $month, int $day, int $area, int $room) : string
{
  $html = '';

  $html .= '<nav class="view">';
  $html .= '<div class="container">';  // helps the CSS

  $views = array('day' => 'nav_day',
                 'week' => 'nav_week',
                 'month' => 'nav_month');

  foreach ($views as $view => $token)
  {
    $this_view_all = $view_all ?? 1;

    $vars = array('view'      => $view,
                  'view_all'  => $this_view_all,
                  'page_date' => format_iso_date($year, $month, $day),
                  'area'      => $area,
                  'room'      => $room);

    $query = http_build_query($vars, '', '&');
    $href = multisite("?$query");
    $html .= '<a';
    $html .= ($view == $current_view) ? ' class="selected"' : '';
    $html .= ' href="' . htmlspecialchars($href) . '">' . htmlspecialchars(get_vocab($token)) . '</a>';
  }

  $html .= '</div>';
  $html .= '</nav>';

  return $html;
}


function get_arrow_nav(string $view, int $view_all, int $year, int $month, int $day, int $area, int $room) : string
{
  $html = '';

  switch ($view)
  {
    case 'day':
      $title_prev = get_vocab('daybefore');
      $title_this = get_vocab('gototoday');
      $title_next = get_vocab('dayafter');
      break;
    case 'week':
      $title_prev = get_vocab('weekbefore');
      $title_this = get_vocab('gotothisweek');
      $title_next = get_vocab('weekafter');
      break;
    case 'month':
      $title_prev = get_vocab('monthbefore');
      $title_this = get_vocab('gotothismonth');
      $title_next = get_vocab('monthafter');
      break;
    default:
      throw new \Exception("Unknown view '$view'");
      break;
  }

  $title_prev = htmlspecialchars($title_prev);
  $title_next = htmlspecialchars($title_next);

  $link_prev = get_adjacent_link($view, $view_all, $year, $month, $day, $area, $room, false);
  $link_today = get_today_link($view, $view_all, $area, $room);
  $link_next = get_adjacent_link($view, $view_all, $year, $month, $day, $area, $room, true);

  $link_prev = multisite($link_prev);
  $link_today = multisite($link_today);
  $link_next = multisite($link_next);

  $html .= "<nav class=\"arrow\">\n";
  $html .= "<a class=\"prev\" title=\"$title_prev\" aria-label=\"$title_prev\" href=\"" . htmlspecialchars($link_prev) . "\"></a>";  // Content will be filled in by CSS
  $html .= "<a title= \"$title_this\" aria-label=\"$title_this\" href=\"" . htmlspecialchars($link_today) . "\">" . get_vocab('today') . "</a>";
  $html .= "<a class=\"next\" title=\"$title_next\" aria-label=\"$title_next\" href=\"" . htmlspecialchars($link_next) . "\"></a>";  // Content will be filled in by CSS
  $html .= "</nav>";

  return $html;
}


function get_calendar_nav(string $view, int $view_all, int $year, int $month, int $day, int $area, int $room, bool $hidden=false) : string
{
  $html = '';

  $html .= "<nav class=\"main_calendar" .
           (($hidden) ? ' js_hidden' : '') .
           "\">\n";

  $html .= get_arrow_nav($view, $view_all, $year, $month, $day, $area, $room);
  $html .= get_location_nav($view, $view_all, $year, $month, $day, $area, $room);
  $html .= get_view_nav($view, $view_all, $year, $month, $day, $area, $room);

  $html .= "</nav>\n";

  return $html;
}


function get_date_heading(string $view, int $year, int $month, int $day) : string
{
  global $datetime_formats, $display_timezone,
         $weekstarts, $view_week_number;

  $html = '';
  $time = mktime(12, 0, 0, $month, $day, $year);

  $html .= '<h2 class="date">';

  switch ($view)
  {
    case 'day':
      $html .= datetime_format($datetime_formats['view_day'], $time);
      break;

    case 'week':
      // Display the week number if required, provided the week starts on Monday,
      // otherwise it's spanning two ISO weeks and doesn't make sense.
      if ($view_week_number && ($weekstarts == 1))
      {
        $html .= '<span class="week_number">' .
                 get_vocab('week_number', datetime_format($datetime_formats['week_number'], $time)) .
                 '</span>';
      }
      // Then display the actual dates
      $day_of_week = date('w', $time);
      $our_day_of_week = ($day_of_week + DAYS_PER_WEEK - $weekstarts) % DAYS_PER_WEEK;
      $start_of_week = mktime(12, 0, 0, $month, $day - $our_day_of_week, $year);
      $end_of_week = mktime(12, 0, 0, $month, $day + 6 - $our_day_of_week, $year);
      // We have to cater for three possible cases.  For example
      //    Years differ:                   26 Dec 2016 - 1 Jan 2017
      //    Years same, but months differ:  30 Jan - 5 Feb 2017
      //    Years and months the same:      6 - 12 Feb 2017
      if (date('Y', $start_of_week) != date('Y', $end_of_week))
      {
        $start_format = $datetime_formats['view_week_year'];
      }
      elseif (date('m', $start_of_week) != date('m', $end_of_week))
      {
        $start_format = $datetime_formats['view_week_month'];
      }
      else
      {
        $start_format = $datetime_formats['view_week_date'];
      }
      $html .= datetime_format($start_format, $start_of_week) . ' - ' .
               datetime_format($datetime_formats['view_week_year'], $end_of_week);
      break;

    case 'month':
      $html .= datetime_format($datetime_formats['view_month'], $time);
      break;

    default:
      throw new \Exception("Unknown view '$view'");
      break;
  }

  $html .= '</h2>';

  if ($display_timezone)
  {
    $html .= '<span class="timezone">';
    $html .= get_vocab("timezone") . ": " . datetime_format($datetime_formats['timezone'], $time);
    $html .= '</span>';
  }

  return $html;
}


// Get non-standard form variables
$refresh = get_form_var('refresh', 'int');
$timetohighlight = get_form_var('timetohighlight', 'int');

// The room select uses a negative value of $room to signify that we want to view all
// rooms in an area.   The absolute value of $room is the current room.
if ($room < 0)
{
  $room = abs($room);
  $view_all = 1;
}

// We only support the day view in kiosk mode at the moment
if (isset($kiosk))
{
  $view = 'day';
}

$is_ajax = is_ajax();

// If we're using the 'db' authentication type, check to see if MRBS has just been installed
// and, if so, redirect to the edit_users page so that they can set up users.
if (($auth['type'] == 'db') && (count(auth()->getUsers()) == 0))
{
  location_header('edit_users.php');
}

// Check the user is authorised for this page
if (!checkAuthorised(this_page(), $refresh))
{
  exit;
}

switch ($view)
{
  case 'week':
    $inner_html = week_table_innerhtml($view, $view_all, $year, $month, $day, $area, $room, $timetohighlight);
    break;
  case 'month':
    $inner_html = month_table_innerhtml($view, $view_all, $year, $month, $day, $area, $room);
    break;
  default:
    if ($view !== 'day')
    {
      trigger_error("Unknown view '$view'", E_USER_WARNING);
    }
    $inner_html = day_table_innerhtml($view, $year, $month, $day, $area, $room, $timetohighlight, $kiosk);
    break;
}

$date_heading = get_date_heading($view, $year, $month, $day);

if ($refresh)
{
  echo json_encode(array(
    'date_heading' => $date_heading,
    'inner_html' => $inner_html
  ));
  exit;
}

// print the page header
$context = array(
    'view'      => $view,
    'view_all'  => $view_all,
    'year'      => $year,
    'month'     => $month,
    'day'       => $day,
    'area'      => $area,
    'room'      => $room ?? null,
    'kiosk'     => $kiosk ?? null
  );

print_header($context);

echo "<div class=\"minicalendars\">\n";
echo "</div>\n";

echo "<div class=\"view_container js_hidden\">\n";
echo "<div class=\"date_heading\">$date_heading</div>";
echo get_calendar_nav($view, $view_all, $year, $month, $day, $area, $room);

$classes = array('dwm_main');
if ($times_along_top)
{
  $classes[] .= 'times-along-top';
}
if ($view_all && ($view !== 'day'))
{
  $classes[] = 'all_rooms';
}

echo "<div class=\"table_container\">\n";
echo '<table class="' . implode(' ', $classes) . "\" id=\"{$view}_main\" data-resolution=\"$resolution\">\n";
echo $inner_html;
echo "</table>\n";
echo "</div>\n";

// The bottom navigation bar is controlled by JavaScript
echo get_calendar_nav($view, $view_all, $year, $month, $day, $area, $room, true);

echo get_color_key();
echo "</div>\n";
?>
<style>
  td.new.mrbs-slot-selected,
  td.new.mrbs-slot-selected > a.mrbs-slot-link {
    background-color: #cfe2ff !important;
    outline: 2px solid #0d6efd;
    outline-offset: -2px;
  }
  #mrbs-block-toolbar {
    position: fixed;
    bottom: 16px;
    right: 16px;
    z-index: 9999;
    background: #1a3566;
    color: #fff;
    padding: 10px 14px;
    border-radius: 8px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.25);
    display: none;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    font-family: Arial, sans-serif;
  }
  #mrbs-block-toolbar button {
    border: none;
    border-radius: 4px;
    padding: 6px 12px;
    cursor: pointer;
    font-weight: bold;
    font-size: 12px;
  }
  #mrbs-block-submit {
    background: #28a745;
    color: #fff;
  }
  #mrbs-block-clear {
    background: #dc3545;
    color: #fff;
  }
</style>
<div id="mrbs-block-toolbar">
  <span id="mrbs-block-summary">0 slot dipilih</span>
  <button type="button" id="mrbs-block-submit">Ajukan Peminjaman</button>
  <button type="button" id="mrbs-block-clear">Batal</button>
</div>
<script>
(function() {
  var table = document.querySelector('table.dwm_main');
  if (!table) return;

  var isDragging = false;
  var didDrag = false;
  var startCell = null;
  var dragPreviewCells = [];
  var selectedKeys = {};
  var toolbar = document.getElementById('mrbs-block-toolbar');
  var summaryEl = document.getElementById('mrbs-block-summary');
  var submitBtn = document.getElementById('mrbs-block-submit');
  var clearBtn = document.getElementById('mrbs-block-clear');

  function getSlotData(td) {
    var a = td ? td.querySelector('a.mrbs-slot-link') : null;
    if (!a) return null;
    return {
      td: td,
      ruang_id: a.getAttribute('data-ruang-id'),
      area: a.getAttribute('data-area') || '',
      tanggal_mulai: a.getAttribute('data-tanggal-mulai'),
      jam_mulai: a.getAttribute('data-jam-mulai'),
      tanggal_selesai: a.getAttribute('data-tanggal-selesai'),
      jam_selesai: a.getAttribute('data-jam-selesai'),
      key: a.getAttribute('data-ruang-id') + '|' + a.getAttribute('data-tanggal-mulai') + '|' + a.getAttribute('data-jam-mulai')
    };
  }

  function getCellCoords(td) {
    return {
      row: td.parentElement ? td.parentElement.rowIndex : -1,
      col: td.cellIndex
    };
  }

  function getDragRangeCells(cellA, cellB) {
    var dA = getSlotData(cellA);
    var dB = getSlotData(cellB);
    if (!dA || !dB) return [];
    if (dA.ruang_id !== dB.ruang_id || dA.tanggal_mulai !== dB.tanggal_mulai) {
      return [cellA];
    }
    var minTime = dA.jam_mulai <= dB.jam_mulai ? dA.jam_mulai : dB.jam_mulai;
    var maxTime = dA.jam_mulai >= dB.jam_mulai ? dA.jam_mulai : dB.jam_mulai;
    var allLinks = table.querySelectorAll('td.new a.mrbs-slot-link[data-ruang-id="' + dA.ruang_id + '"][data-tanggal-mulai="' + dA.tanggal_mulai + '"]');
    var result = [];
    allLinks.forEach(function(link) {
      var jm = link.getAttribute('data-jam-mulai');
      if (jm >= minTime && jm <= maxTime && link.parentElement) {
        result.push(link.parentElement);
      }
    });
    return result;
  }

  function refreshHighlights() {
    table.querySelectorAll('td.new.mrbs-slot-selected').forEach(function(td) {
      td.classList.remove('mrbs-slot-selected');
    });
    var count = 0;
    Object.keys(selectedKeys).forEach(function(k) {
      var item = selectedKeys[k];
      if (item && item.td) {
        item.td.classList.add('mrbs-slot-selected');
        count++;
      }
    });
    dragPreviewCells.forEach(function(td) {
      if (!td.classList.contains('mrbs-slot-selected')) {
        td.classList.add('mrbs-slot-selected');
        count++;
      }
    });

    if (count > 0) {
      var blocks = buildMergedBlocks();
      if (blocks.length === 1) {
        var b = blocks[0];
        summaryEl.textContent = 'Blok: ' + b.tanggal_mulai + ' (' + b.jam_mulai + ' - ' + b.jam_selesai + ')';
      } else {
        summaryEl.textContent = blocks.length + ' blok waktu dipilih (' + count + ' slot)';
      }
      toolbar.style.display = 'flex';
    } else {
      toolbar.style.display = 'none';
    }
  }

  function buildMergedBlocks() {
    var items = Object.keys(selectedKeys).map(function(k) { return selectedKeys[k]; });
    items.sort(function(a, b) {
      if (a.ruang_id !== b.ruang_id) return Number(a.ruang_id) - Number(b.ruang_id);
      if (a.tanggal_mulai !== b.tanggal_mulai) return a.tanggal_mulai.localeCompare(b.tanggal_mulai);
      return a.jam_mulai.localeCompare(b.jam_mulai);
    });
    var merged = [];
    items.forEach(function(item) {
      var last = merged.length > 0 ? merged[merged.length - 1] : null;
      if (last && last.ruang_id === item.ruang_id && last.tanggal_mulai === item.tanggal_mulai && last.jam_selesai === item.jam_mulai) {
        last.jam_selesai = item.jam_selesai;
        last.tanggal_selesai = item.tanggal_selesai;
      } else {
        merged.push({
          ruang_id: item.ruang_id,
          area: item.area,
          tanggal_mulai: item.tanggal_mulai,
          jam_mulai: item.jam_mulai,
          tanggal_selesai: item.tanggal_selesai,
          jam_selesai: item.jam_selesai
        });
      }
    });
    return merged;
  }

  table.addEventListener('click', function(e) {
    var a = e.target.closest('a.mrbs-slot-link');
    if (!a) return;
    if (e.ctrlKey || e.metaKey || e.shiftKey) {
      e.preventDefault();
      e.stopPropagation();
      var td = a.parentElement;
      var d = getSlotData(td);
      if (d) {
        if (selectedKeys[d.key]) {
          delete selectedKeys[d.key];
        } else {
          selectedKeys[d.key] = d;
        }
        refreshHighlights();
      }
      return;
    }
    if (Object.keys(selectedKeys).length > 0) {
      e.preventDefault();
    }
  });

  clearBtn.addEventListener('click', function() {
    selectedKeys = {};
    dragPreviewCells = [];
    didDrag = false;
    refreshHighlights();
  });

  submitBtn.addEventListener('click', function() {
    var blocks = buildMergedBlocks();
    if (blocks.length === 0) return;
    var baseUrl = <?= json_encode(site_url('suratpeminjaman/create')) ?>;
    var url;
    if (blocks.length === 1) {
      var b = blocks[0];
      var params = new URLSearchParams({
        prefill: '1',
        from_calendar: '1',
        ruang_id: b.ruang_id,
        area: b.area,
        tanggal_mulai: b.tanggal_mulai,
        jam_mulai: b.jam_mulai,
        tanggal_selesai: b.tanggal_selesai,
        jam_selesai: b.jam_selesai
      });
      url = baseUrl + '?' + params.toString();
    } else {
      var params = new URLSearchParams({
        prefill: '1',
        from_calendar: '1',
        blocks: JSON.stringify(blocks)
      });
      url = baseUrl + '?' + params.toString();
    }
    window.top.location.href = url;
  });
})();
</script>
<?php
print_footer();
