<?php
/**
 * List of prospects page
 * Displays a paginated list of prospects (client = 2) from the societe table
 */

// Include required files
require '../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';

// Load language
$langs->load("companies");

// Security check - ensure user has permission to view this page
if (!$user->rights->societe->lire) {
    accessforbidden();
}

// Get and sanitize input parameters
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('page') ? GETPOST('page', 'int') : 0;
if ($page < 0) $page = 0;

$limit = GETPOSTISSET('limit') ? GETPOST('limit', 'int') : $conf->liste_limit;
if ($limit <= 0) $limit = 20; // Default limit
$offset = $limit * $page;

// Validate sort parameters
$allowed_sort_fields = array('s.rowid', 's.nom', 's.town');
if (!in_array($sortfield, $allowed_sort_fields)) {
    $sortfield = 's.nom'; // Default sort field
}

$allowed_sort_orders = array('ASC', 'DESC');
if (!in_array($sortorder, $allowed_sort_orders)) {
    $sortorder = 'ASC'; // Default sort order
}

// Count total number of prospects
$sql_count = "SELECT COUNT(s.rowid) as count FROM ".MAIN_DB_PREFIX."societe as s WHERE s.client = 2";
$resql_count = $db->query($sql_count);
$totalnboflines = 0;

if ($resql_count) {
    $obj_count = $db->fetch_object($resql_count);
    if ($obj_count) {
        $totalnboflines = $obj_count->count;
    }
    $db->free($resql_count);
} else {
    dol_print_error($db);
    exit;
}

// Build main query
$sql = "SELECT s.rowid, s.nom, s.town FROM ".MAIN_DB_PREFIX."societe as s WHERE s.client = 2";
$sql .= " ORDER BY ".$db->escape($sortfield);
$sql .= " ".$db->escape($sortorder);
$sql .= $db->plimit($limit, $offset);

$resql = $db->query($sql);

// Start page output
llxHeader('', $langs->trans("ListProspects"));

// Print navigation bar
print_barre_liste(
    $langs->trans("ListProspects"), 
    $page, 
    $_SERVER["PHP_SELF"], 
    '', 
    $sortfield, 
    $sortorder, 
    '', 
    $limit, 
    $totalnboflines, 
    '', 
    0, 
    '', 
    '', 
    $limit
);

// Print table header
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print_liste_field_titre("ID", $_SERVER["PHP_SELF"], "s.rowid", '', '', '', $sortfield, $sortorder);
print_liste_field_titre("Name", $_SERVER["PHP_SELF"], "s.nom", '', '', '', $sortfield, $sortorder);
print_liste_field_titre("Town", $_SERVER["PHP_SELF"], "s.town", '', '', '', $sortfield, $sortorder);
print "</tr>\n";

// Print table rows
if ($resql) {
    $num = $db->num_rows($resql);
    $i = 0;
    
    while ($i < $num) {
        $obj = $db->fetch_object($resql);
        if (!$obj) break;
        
        print '<tr class="oddeven">';
        print '<td>'.dol_escape_htmltag($obj->rowid).'</td>';
        print '<td>'.dol_escape_htmltag($obj->nom).'</td>';
        print '<td>'.dol_escape_htmltag($obj->town ? $obj->town : '').'</td>';
        print "</tr>\n";
        
        $i++;
    }
    
    $db->free($resql);
} else {
    // Handle query error
    dol_print_error($db);
    print '<tr><td colspan="3">'.$langs->trans("ErrorOccurred").'</td></tr>';
}

print '</table>';

// Show info if no records found
if ($totalnboflines == 0) {
    print '<div class="opacitymedium">'.$langs->trans("NoRecordsFound").'</div>';
}

// End page
llxFooter();
$db->close();
?>