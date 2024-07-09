<?php
namespace MRBS;


function link($href, $add_version=false, $media=null)
{
  if(str_contains($href, 'mrbs_assets')) { 
    $href = base_url() . $href;
  }
  echo '<link rel="stylesheet" type="text/css" href="';
  $value = ($add_version) ? add_version($href) : $href;
  echo htmlspecialchars($value) . '"';
  if (isset($media))
  {
    echo " media=\"$media\"";
  }
  echo ">\n";
}


global $custom_css_url;
global $debug;

link(($debug) ? 'mrbs_assets/jquery/ui/css/jquery-ui.structure.css' : 'mrbs_assets/jquery/ui/css/jquery-ui.structure.min.css', true);
link(($debug) ? 'mrbs_assets/jquery/ui/css/cupertino/jquery-ui.theme.css' : 'mrbs_assets/jquery/ui/css/cupertino/jquery-ui.theme.min.css', true);
link(($debug) ? 'mrbs_assets/jquery/datatables/datatables.css' : 'mrbs_assets/jquery/datatables/datatables.min.css', true);
link('mrbs_assets/js/flatpickr/css/flatpickr.min.css', true);
link('mrbs_assets/jquery/select2/dist/css/select2.min.css', true);
link(multisite('mrbs/css|mrbs.css.php'), true);

if (using_rtl_lang())
{
  link(multisite('mrbs/css|mrbs-rtl.css.php'), true);
}

link(multisite('mrbs/css|mrbs-print.css.php'), true, 'print');

echo "<!--[if IE]>\n";
link('mrbs_assets/css/mrbs-ie.css', true);
if (using_rtl_lang())
{
  link('mrbs_assets/css/mrbs-ie-rtl.css', true);
}
echo "<![endif]-->\n";

if (isset($custom_css_url))
{
  link($custom_css_url, true);
}
