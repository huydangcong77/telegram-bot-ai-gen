<?php
/* Copyright (C) 2024 Prospects List
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../main.inc.php")) {
    $res = include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';

// Load translation files required by the page
$langs->loadLangs(array("companies", "other"));

// Get parameters
$action = GETPOST('action', 'aZ09');
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('page') ? GETPOST('page', 'int') : 0;
if (empty($page) || $page < 0) {
    $page = 0;
}

// Initialize technical objects
$object = new Societe($db);

// Initialize array of search criterias
$search_all = GETPOST("search_all", 'alpha');
$search = array();

// Load variable for pagination
$limit = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : $conf->liste_limit;
if (empty($limit)) {
    $limit = $conf->liste_limit;
}
$offset = $limit * $page;

// Security check
if (!$user->hasRight('societe', 'lire')) {
    accessforbidden();
}

/*
 * Actions
 */

// None

/*
 * View
 */

$form = new Form($db);

$title = $langs->trans("ListOfProspects");
$help_url = '';

llxHeader('', $title, $help_url);

// Count total number of records
$sql = "SELECT COUNT(s.rowid) as nb";
$sql .= " FROM ".MAIN_DB_PREFIX."societe as s";
$sql .= " WHERE s.entity IN (".getEntity('societe').")";
$sql .= " AND s.client IN (2, 3)"; // 2=Prospect, 3=Prospect/Customer

$resql = $db->query($sql);
if ($resql) {
    $obj = $db->fetch_object($resql);
    $nbtotalofrecords = $obj->nb;
} else {
    dol_print_error($db);
}

// Build and execute select query
$sql = "SELECT s.rowid, s.nom as name, s.town, s.zip, s.country_code, s.client, s.status";
$sql .= " FROM ".MAIN_DB_PREFIX."societe as s";
$sql .= " WHERE s.entity IN (".getEntity('societe').")";
$sql .= " AND s.client IN (2, 3)"; // 2=Prospect, 3=Prospect/Customer

// Add search filter
if (!empty($search_all)) {
    $sql .= " AND (s.nom LIKE '%".$db->escape($search_all)."%' OR s.town LIKE '%".$db->escape($search_all)."%')";
}

// Count total qualified records
$nbtotalofrecords = '';
if (!getDolGlobalInt('MAIN_DISABLE_FULL_SCANLIST')) {
    $sqlforcount = preg_replace('/^SELECT[A-Za-z0-9\.\*\,\s\(\)]+FROM/i', 'SELECT COUNT(*) as nbtotalofrecords FROM', $sql);
    $resql = $db->query($sqlforcount);
    if ($resql) {
        $objforcount = $db->fetch_object($resql);
        $nbtotalofrecords = $objforcount->nbtotalofrecords;
    } else {
        dol_print_error($db);
    }
}

// Complete request and execute it with limit
if (!empty($sortfield)) {
    $sql .= $db->order($sortfield, $sortorder);
} else {
    $sql .= " ORDER BY s.nom ASC";
}

if (!empty($limit)) {
    $sql .= $db->plimit($limit + 1, $offset);
}

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}

$num = $db->num_rows($resql);

// Output page
// --------------------------------------------------------------------

$arrayofselected = is_array($toselect) ? $toselect : array();

$param = '';
if (!empty($search_all)) {
    $param .= '&search_all='.urlencode($search_all);
}
if (!empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) {
    $param .= '&contextpage='.urlencode($contextpage);
}
if ($limit > 0 && $limit != $conf->liste_limit) {
    $param .= '&limit='.((int) $limit);
}

$newcardbutton = '';
if ($user->hasRight('societe', 'creer')) {
    $newcardbutton = dolGetButtonTitle($langs->trans('NewThirdParty'), '', 'fa fa-plus-circle', DOL_URL_ROOT.'/societe/card.php?action=create&client=2');
}

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
if ($optioncss != '') {
    print '<input type="hidden" name="optioncss" value="'.$optioncss.'">';
}
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';

print_barre_liste($title, $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, '', $num, $nbtotalofrecords, 'building', 0, $newcardbutton, '', $limit, 0, 0, 1);

if (!empty($search_all)) {
    $setupstring = '';
    foreach ($fieldstosearchall as $key => $val) {
        $fieldstosearchall[$key] = $langs->trans($val);
        $setupstring .= $key."=".$val.";";
    }
    print '<!-- Search done like if MYOBJECT_QUICKSEARCH_ON_FIELDS = '.$setupstring.' -->'."\n";
    print '<div class="divsearchfieldfilter">'.$langs->trans("FilterOnInto", $search_all).join(', ', $fieldstosearchall).'</div>';
}

$moreforfilter = '';

$parameters = array();
$reshook = $hookmanager->executeHooks('printFieldPreListTitle', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
if (empty($reshook)) {
    $moreforfilter .= $hookmanager->resPrint;
}

if (!empty($moreforfilter)) {
    print '<div class="liste_titre liste_titre_bydiv centpercent">';
    print $moreforfilter;
    print '</div>';
}

$varpage = empty($contextpage) ? $_SERVER["PHP_SELF"] : $contextpage;
$selectedfields = $form->multiSelectArrayWithCheckbox('selectedfields', $arrayfields, $varpage, getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN', '')); // This also change content of $arrayfields

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottomiftotal liste'.($moreforfilter ? " listwithfilterbefore" : "").'">'."\n";

// Fields title search
// --------------------------------------------------------------------
print '<tr class="liste_titre_filter">';

// Action column
if (getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
    print '<td class="liste_titre middle">';
    $searchpicto = $form->showFilterButtons('left');
    print $searchpicto;
    print '</td>';
}

print '<td class="liste_titre">';
print '<input type="text" class="flat maxwidth75" name="search_all" value="'.dol_escape_htmltag($search_all).'">';
print '</td>';
print '<td class="liste_titre">&nbsp;</td>';
print '<td class="liste_titre">&nbsp;</td>';
print '<td class="liste_titre">&nbsp;</td>';

// Action column
if (!getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
    print '<td class="liste_titre middle">';
    $searchpicto = $form->showFilterButtons();
    print $searchpicto;
    print '</td>';
}

print '</tr>'."\n";

$totalarray = array();
$totalarray['nbfield'] = 0;

// Fields title label
// --------------------------------------------------------------------
print '<tr class="liste_titre">';

// Action column
if (getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
    print_liste_field_titre($selectedfields, $_SERVER["PHP_SELF"], "", '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ');
    $totalarray['nbfield']++;
}

print_liste_field_titre("ThirdPartyName", $_SERVER["PHP_SELF"], "s.nom", '', $param, '', $sortfield, $sortorder);
$totalarray['nbfield']++;

print_liste_field_titre("Town", $_SERVER["PHP_SELF"], "s.town", '', $param, '', $sortfield, $sortorder);
$totalarray['nbfield']++;

print_liste_field_titre("Zip", $_SERVER["PHP_SELF"], "s.zip", '', $param, '', $sortfield, $sortorder);
$totalarray['nbfield']++;

print_liste_field_titre("Status", $_SERVER["PHP_SELF"], "s.status", '', $param, '', $sortfield, $sortorder);
$totalarray['nbfield']++;

// Action column
if (!getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
    print_liste_field_titre($selectedfields, $_SERVER["PHP_SELF"], "", '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ');
    $totalarray['nbfield']++;
}

print '</tr>'."\n";

// Loop on record
// --------------------------------------------------------------------
$i = 0;
$savnbfield = $totalarray['nbfield'];
$totalarray = array();
$totalarray['nbfield'] = 0;
$imaxinloop = ($limit ? min($num, $limit) : $num);

while ($i < $imaxinloop) {
    $obj = $db->fetch_object($resql);
    if (empty($obj)) break; // Should not happen

    $object->id = $obj->rowid;
    $object->ref = $obj->name;

    print '<tr class="oddeven">';

    // Action column
    if (getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
        print '<td class="nowrap center">';
        if ($massactionbutton || $massaction) {   // If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
            $selected = 0;
            if (in_array($object->id, $arrayofselected)) $selected = 1;
            print '<input id="cb'.$object->id.'" class="flat checkforselect" type="checkbox" name="toselect[]" value="'.$object->id.'"'.($selected ? ' checked="checked"' : '').'>';
        }
        print '</td>';
        if (!$i) $totalarray['nbfield']++;
    }

    // Ref
    print '<td class="nowraponall">';
    print $object->getNomUrl(1);
    print '</td>';
    if (!$i) $totalarray['nbfield']++;

    // Town
    print '<td class="tdoverflowmax200" title="'.dol_escape_htmltag($obj->town).'">';
    print dol_escape_htmltag($obj->town);
    print '</td>';
    if (!$i) $totalarray['nbfield']++;

    // Zip
    print '<td class="nowraponall">';
    print dol_escape_htmltag($obj->zip);
    print '</td>';
    if (!$i) $totalarray['nbfield']++;

    // Status
    print '<td class="nowraponall">';
    print $object->getLibStatut(5);
    print '</td>';
    if (!$i) $totalarray['nbfield']++;

    // Action column
    if (!getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
        print '<td class="nowrap center">';
        if ($massactionbutton || $massaction) {   // If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
            $selected = 0;
            if (in_array($object->id, $arrayofselected)) $selected = 1;
            print '<input id="cb'.$object->id.'" class="flat checkforselect" type="checkbox" name="toselect[]" value="'.$object->id.'"'.($selected ? ' checked="checked"' : '').'>';
        }
        print '</td>';
        if (!$i) $totalarray['nbfield']++;
    }

    print '</tr>'."\n";

    $i++;
}

// Show total line
include DOL_DOCUMENT_ROOT.'/core/tpl/list_print_total.tpl.php';

// If no record found
if ($num == 0) {
    $colspan = 1;
    foreach ($arrayfields as $key => $val) {
        if (!empty($val['checked'])) {
            $colspan++;
        }
    }
    print '<tr><td colspan="'.$colspan.'"><span class="opacitymedium">'.$langs->trans("NoRecordFound").'</span></td></tr>';
}

$db->free($resql);

$parameters = array('arrayfields' => $arrayfields, 'sql' => $sql);
$reshook = $hookmanager->executeHooks('printFieldListFooter', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
print $hookmanager->resPrint;

print '</table>'."\n";
print '</div>'."\n";

print '</form>'."\n";

// End of page
llxFooter();
$db->close();