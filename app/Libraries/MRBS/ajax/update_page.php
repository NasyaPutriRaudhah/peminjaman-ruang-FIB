<?php
namespace MRBS;

// An Ajax page to update the current page in the server. Called by the client when it switches URL
// on the fly.

use MRBS\Form\Form;

require APPPATH . 'Libraries/MRBS/defaultincludes.inc.php';

// Check the CSRF token
Form::checkToken();

$page = get_form_var('page', 'string');

if (isset($page) && ($page !== ''))
{
  mrbs_session()->updatePage($page);
}
