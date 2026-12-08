<?php
// ---------------------------------------------------------------
// :: Doc Finder
// ----------------------------------------------------------------
//
// 	Short Description:
//         Ajax powered search and replace for the manager.
//
//   Version:
//         1.8 (PHP 8)
//
//   Created by:
// 	    Bogdan Günther (http://www.medianotions.de - bg@medianotions.de)
//
//
// ----------------------------------------------------------------
// :: Copyright & Licencing
// ----------------------------------------------------------------
//
//   GNU General Public License (GPL - http://www.gnu.org/copyleft/gpl.html)
//
//

function printResultTabs($search, $searchOptions, $searchPlacesArray)
{
    // if the search string is empty put message and return
    if (!$search['string']) {
        $output = '<p class="empty">[+lang.search_empty+].</p>

        <script type="text/javascript">
            // refresh results head info
            $("results_info").setText(df_lang.results_none);
            $("results_string").setStyles("display: none;");
            $("time_info").setStyles("display: none;");
            $("replace_info").setStyles("display: none;");
        </script>';

        return $output;
    }

    // build tabs
    $output = '
        <div class="tab-pane" id="tabPaneResults">
        <script type="text/javascript">var tpResults = null;
            tpResults = new WebFXTabPane($("tabPaneResults"));
        </script>';

    $resultsTotal = 0;
    $results = array();

    // loop through tabs
    foreach ($searchPlacesArray as $tab) {
        $id = $tab['id'];
        $name = $tab['name'];

        // skip non active search places
        if (!isset($searchOptions['search_place_' . $id]) || $searchOptions['search_place_' . $id] != 'checked="checked"') continue;

        // get results
        $results[$id] = printResultTables($id, $search, $searchOptions, false, $searchPlacesArray);

        // print tab only if there are hits
        if ($results[$id]['hits']) {
            $output .= '
            <!-- Tab: ' . $name . ' -->
                <div class="tab-page" id="tab' . $id . '">
                    <h2 class="tab">' . $name . ' (<span id="hits' . $id . '"></span>)</h2>' .
                $results[$id]['html'] . '
                    <script type="text/javascript">
                        tpResults.addTabPage($("tab' . $id . '"));
                        $("hits' . $id . '").setText("' . $results[$id]['hits'] . '");
                    </script>
                </div>';
            $resultsTotal += $results[$id]['hits'];
        }
    }

    if ($resultsTotal == 0) {
        $output .= '<p class="empty">[+lang.no_results+].</p>';
    } else { // print combined view

        // set ID and name
        $id = "CombinedView";
        $name = "[+lang.combined_view+]";

        // get results
        $results[$id] = printResultTables($id, $search, $searchOptions, $results, $searchPlacesArray);

        $output .= '
        <!-- Tab: Combined View -->
        <div class="tab-page" id="tab' . $id . '">
            <h2 class="tab">' . $name . ' (<span id="hits' . $id . '"></span>)</h2>

            ' . $results[$id]['html'] . '

            <script type="text/javascript">
                tpResults.addTabPage($("tab' . $id . '"));
                $("hits' . $id . '").setText("' . $resultsTotal . '");
            </script>
        </div>';
    }

    $output .= '</div>';

    // adapt results headline
    $output .= '<script type="text/javascript">
        $("results_string").setStyles("display: inline;");
        $("results_info").setText("' . $resultsTotal . '");
    </script>
    ';

    // adapt results headline if there was a string replace
    if ($searchOptions['replace_mode']) {
        $output .= '
            <script type="text/javascript">
                // refresh results head info
                $("replace_string").setText("' . addslashes(htmlspecialchars($searchOptions['replace'], ENT_QUOTES, 'UTF-8')) . '");
                $("replace_info").setStyles("display: inline;");' . ($resultsTotal > 0 ? '
                // refresh doc tree in the left frame
                if (parent.tree && parent.tree.location) parent.tree.location.reload();' : '') . '
            </script>';
    } else {
        $output .= '
        <script type = "text/javascript">
            // show replace info
            $("replace_info") . setStyles("display: none;");
        </script >';
    }
    return $output;
}


function printResultTables($area, $search, $searchOptions, $results, $searchPlacesArray)
{
    global $modx;

    // set sortable class if sortable tables are enabled
    $sortableClass = !empty($searchOptions['sortable_tables']) ? "sortable" : "";

    $output = '';
    $counter = 0;
    $searchResultsArray = array();
    switch ($area) {
        // print Documents and TV values results table
        case "DocAndTVV":

            // get results
            $searchResultsArray = getDocAndTVVResults($search, $searchOptions);
            // print table top
            if ($searchResultsArray) {
                $output .= '
                <table class="DocAndTVV" id="' . $area . '">
                    <thead>
                    <tr>
                        <th class="no align_right ' . $sortableClass . '" axis="number">#</th>
                        <th class="type">[+lang.type+]</th>
                        <th class="id align_right ' . $sortableClass . '" axis="number">[+lang.id+]</th>
                        <th class="title ' . $sortableClass . '" axis="string">[+lang.pagetitle+]</th>
                        <th class="title ' . $sortableClass . '" axis="string">[+lang.longtitle+]</th>
                        <th class="title ' . $sortableClass . '" axis="date">[+lang.created_on+]</th>
                        <th class="title ' . $sortableClass . '" axis="date">[+lang.edited_on+]</th>';
                if ($search['string'] != "ALL") {
                    $output .= '
                        <th class="found_in ' . $sortableClass . '" axis="string">[+lang.found_in+]</th>';
                }
                $output .= '
                        <th class="functions">[+lang.functions+]</th>
                    </tr>
                    </thead>

                    <tbody>';
            }

            // print results
            $counter = 0;
            if ($searchResultsArray) {
                foreach ($searchResultsArray as $searchResults) {
                    // set URLs
                    $urlEdit = "index.php?a=" . $searchPlacesArray[$area]['edit'] . "&amp;id=" . $searchResults['id'];
                    $urlInfo = "index.php?a=" . $searchPlacesArray[$area]['info'] . "&amp;id=" . $searchResults['id'];
                    $urlOpen = $modx->makeUrl(intval($searchResults['id']));
                    $pagetitle_class = "";

                    // set CSS classes
                    if ($searchResults['hidemenu']) {
                        $pagetitle_class .= " hidemenu";
                    };
                    if ($searchResults['published']) {
                        $pagetitle_class .= " published";
                    };

                    // check document type
                    if ($modx->getDocumentChildren($searchResults['id'])) {
                        $iconName = "[+icon.tree_folder_new+]";
                    } else {
                        $iconName = "[+icon.tree_page+]";
                    }

                    // output result
                    $output .= '
                    <tr>
                        <td class="no align_right">' . ($counter + 1) . '</td>
                        <td class="type">
                            ' . $iconName . '
                        </td>
                        <td class="id align_right">' . $searchResults['id'] . '</td>
                        <td class="pagetitle' . $pagetitle_class . '">
                            <strong><a href="' . $urlEdit . '" target="main" title="[+lang.edit+]">' . $searchResults['pagetitle'] . '</a></strong>
                            <small>' . printDocumentBranch(isset($searchResults['parentsArray']) ? $searchResults['parentsArray'] : array()) . '</small>
                        </td>
                        <td class="longtitle">' . $searchResults['longtitle'] . '</td>
                        <td class="createdon">' . $modx->toDateFormat($searchResults['createdon']) . '</td>
                        <td class="editedon">' . $modx->toDateFormat($searchResults['editedon']) . '</td>';
                    if ($search['string'] != "ALL") {
                        $output .= '
                        <td class="found_in">' . substr($searchResults['found_in'], 2) . '</td>';
                    }
                    $output .= '
                        <td class="functions">
                            <a href="' . $urlEdit . '" target="main" title="[+lang.edit+]"><img src="[+icon.icons_save+]" alt="[+lang.edit+]"/></a>
                            <a href="' . $urlInfo . '" target="main" title="[+lang.info+]"><img src="[+icon.icons_information+]" alt="[+lang.info+]"/></a>
                            <a href="' . $urlOpen . '" title="[+lang.preview+]" target="_blank"><img src="[+icon.icons_preview_resource+]" alt="[+lang.preview+]"/></a>
                        </td>
                    </tr>';

                    $counter++;
                }
            } else {
                $output .= '<p class="empty">[+lang.no_results+].</p>';
            }

            // print table bottom
            if ($searchResultsArray) {
                $output .= '
                </tbody>
                </table>';

                if ($searchOptions['sortable_tables']) {
                    $output .= '
                    <script type="text/javascript">
                        window.addEvent("domready", function () {
                            // activate sortable table
                            var DocAndTVV_Table = new sortableTable("' . $area . '");
                        });
                    </script>';
                }
            }
            break;

        // print Template results table
        case "Templates":
        case "TVs":
        case "Chunks":
        case "Snippets":
        case "Plugins":
        case "Modules":

            // get results
            $searchResultsArray = getResourcesResults($area, $search, $searchOptions);

            // print table top
            if ($searchResultsArray) {
                $output .= '
                <table class="Resources" id="' . $area . '_table">
                <thead>
                <tr>
                    <th class="no align_right ' . $sortableClass . '" axis="number">#</th>
                    <th class="align_right id ' . $sortableClass . '" axis="number">[+lang.id+]</th>
                    <th class="name ' . $sortableClass . '" axis="string">[+lang.name+]</th>
                    <th class="description ' . $sortableClass . '" axis="string">[+lang.description+]</th>';
                if ($search['string'] != "ALL") {
                    $output .= '
                    <th class="found_in ' . $sortableClass . '" axis="string">[+lang.found_in+]</th>';
                }
                $output .= '
                    <th class="functions">[+lang.functions+]</th>
                </tr>
                </thead>

                <tbody>';
            }

            // print results
            $counter = 0;
            if ($searchResultsArray) {
                foreach ($searchResultsArray as $searchResults) {
                    // set URLs
                    $urlEdit = "index.php?a=" . $searchPlacesArray[$area]['edit'] . "&amp;id=" . $searchResults['id'];

                    // take care of different name IDs
                    if (!empty($searchResults['templatename'])) {
                        $searchResults['name'] = $searchResults['templatename'];
                    }

                    // output result
                    $output .= '
                    <tr>
                        <td class="no align_right">' . ($counter + 1) . '</td>
                        <td class="id align_right">' . $searchResults['id'] . '</td>
                        <td class="name"><a href="' . $urlEdit . '" target="main" title="[+lang.edit+]">' . $searchResults['name'] . '</a></td>
                        <td class="description">' . $searchResults['description'] . '</td>';
                    if ($search['string'] != "ALL") {
                        $output .= '
                        <td class="found_in">' . substr($searchResults['found_in'], 2) . '</td>';
                    }
                    $output .= '
                        <td class="functions">
                            <a href="' . $urlEdit . '" target="main" title="[+lang.edit+]"><img src="[+icon.icons_save+]" alt="[+lang.edit+]"/></a>
                        </td>
                    </tr>';

                    $counter++;
                }
            } else {
                $output .= '<p class="empty">[+lang.no_results+].</p>';
            }

            // print table bottom
            if ($searchResultsArray) {
                $output .= '
                </tbody>
                </table>';

                if ($searchOptions['sortable_tables']) {
                    $output .= '
                    <script type="text/javascript">
                        window.addEvent("domready", function () {
                            // activate sortable table
                            var Resources_Table = new sortableTable("' . $area . '_table");
                        });
                    </script>';
                }
            }
            break;

        // print Combined View
        case "CombinedView":

            // print table top
            $output .= '
            <table class="Resources" id="' . $area . '">
                <thead>
                <tr>
                    <th class="no align_right ' . $sortableClass . '" axis="number">#</th>
                    <th class="align_right id ' . $sortableClass . '" axis="number">[+lang.id+]</th>
                    <th class="name ' . $sortableClass . '" axis="string">[+lang.type+]</th>
                    <th class="name ' . $sortableClass . '" axis="string">[+lang.pagetitle+] / [+lang.name+]</th>
                    <th class="description ' . $sortableClass . '" axis="string">[+lang.longtitle+] / [+lang.description+]</th>
                    <th class="title ' . $sortableClass . '" axis="date">[+lang.created_on+]</th>
                    <th class="title ' . $sortableClass . '" axis="date">[+lang.edited_on+]</th>';
            if ($search['string'] != "ALL") {
                $output .= '
                    <th class="found_in ' . $sortableClass . '" axis="string">[+lang.found_in+]</th>';
            }
            $output .= '
                    <th class="functions">[+lang.functions+]</th>
                </tr>
                </thead>

                <tbody>';

            // loop through search places
            $counter = 0;
            foreach ($searchPlacesArray as $section) {
                // ger search results
                $searchResultsArray = (is_array($results) && isset($results[$section['id']]['array'])) ? $results[$section['id']]['array'] : array();

                if ($searchResultsArray) {
                    foreach ($searchResultsArray as $searchResults) {
                        // set values for the documents
                        if ($section['id'] == "DocAndTVV") {
                            // set URLs
                            $urlEdit = "index.php?a=" . $searchPlacesArray[$section['id']]['edit'] . "&amp;id=" . $searchResults['id'];
                            $urlInfo = "index.php?a=" . $searchPlacesArray[$section['id']]['info'] . "&amp;id=" . $searchResults['id'];
                            $urlOpen = $modx->makeUrl(intval($searchResults['id']));

                            // set values
                            $name = $searchResults['pagetitle'];
                            $description = $searchResults['longtitle'];
                            $createdon = $modx->toDateFormat($searchResults['createdon']);
                            $editedon = $modx->toDateFormat($searchResults['editedon']);
                        } else { // set values for the resources
                            // set URLs
                            $urlEdit = "index.php?a=" . $searchPlacesArray[$section['id']]['edit'] . "&amp;id=" . $searchResults['id'];

                            // set values
                            if (!empty($searchResults['templatename'])) $searchResults['name'] = $searchResults['templatename'];
                            $name = isset($searchResults['name']) ? $searchResults['name'] : '';
                            $description = isset($searchResults['description']) ? $searchResults['description'] : '';
                            if (!empty($searchResults['createdon'])) $createdon = $modx->toDateFormat($searchResults['createdon']);
                            else $createdon = "&ndash;";
                            if (!empty($searchResults['editedon'])) $editedon = $modx->toDateFormat($searchResults['editedon']);
                            else $editedon = "&ndash;";
                        }

                        // set common values
                        $type = substr($section['name'], 0, strlen($section['name']));


                        // output result

                        $output .= '
                        <tr>
                            <td class="no align_right">' . ($counter + 1) . '</td>
                            <td class="id align_right">' . $searchResults['id'] . '</td>
                            <td class="type">' . $type . '</td>
                            <td class="name"><a href="' . $urlEdit . '" target="main" title="[+lang.edit+]">' . $name . '</a></td>
                            <td class="description">' . $description . '</td>
                            <td class="createdon">' . $createdon . '</td>
                            <td class="editedon">' . $editedon . '</td>';
                        if ($search['string'] != "ALL") {
                            $output .= '<td class="found_in">' . substr($searchResults['found_in'], 2) . '</td>';
                        }
                        $output .= '
                            <td class="functions">
                                <a href="' . $urlEdit . '" target="main" title="[+lang.edit+]"><img src="[+icon.icons_save+]" alt="[+lang.edit+]"/></a>';
                        if ($section['id'] == "DocAndTVV") {
                            $output .= '
                                <a href="' . $urlInfo . '" target="main" title="[+lang.info+]"><img src="[+icon.icons_information+]" alt="[+lang.info+]"/></a>
                                <a href="' . $urlOpen . '" title="[+lang.preview+]" target="_blank"><img src="[+icon.icons_preview_resource+]" alt="[+lang.preview+]"/></a>';
                        }
                        $output .= '
                            </td>
                        </tr>';

                        $pagetitle_class = "";
                        $counter++;
                    }
                }
            }

            // print table bottom
            $output .= '
                </tbody>
                </table>';

            if ($searchOptions['sortable_tables']) {
                $output .= '<script type="text/javascript">
                window.addEvent("domready", function () {
                    // activate sortable table
                    var CombinedView_Table = new sortableTable("' . $area . '");
                });
            </script>';
            }
            break;
    }

    // $results is false for the single tabs: build a new array
    // (automatic conversion of false to array is deprecated since PHP 8.1)
    return array(
        'hits' => $counter,
        'html' => $output,
        'array' => $searchResultsArray
    );
}

function getDocAndTVVResults($search, $searchOptions)
{
    global $modx;

    $searchResultsArray = array();
    $sqlWhere = '';
    $searchField = '';
    $parentsFilter = isset($search['parentsArray']) ? $search['parentsArray'] : array();

    // set SQL data selection
    $sqlSelection = "id, pagetitle, longtitle, published, hidemenu, description, alias, introtext, menutitle, content, createdon, editedon";

    // set search fields
    $searchFieldArray = explode(", ", $sqlSelection);

    // search in all defined fields
    $dbTable = $modx->getFullTableName("site_content");
    foreach ($searchFieldArray as $searchField) {
        // Filter: Check where to search in and where to skip
        if (empty($searchOptions['id']) and $searchField == "id") continue;
        if (empty($searchOptions['pagetitle']) and $searchField == "pagetitle") continue;
        if (empty($searchOptions['longtitle']) and $searchField == "longtitle") continue;
        if (empty($searchOptions['description']) and $searchField == "description") continue;
        if (empty($searchOptions['alias']) and $searchField == "alias") continue;
        if (empty($searchOptions['introtext']) and $searchField == "introtext") continue;
        if (empty($searchOptions['menutitle']) and $searchField == "menutitle") continue;
        if (empty($searchOptions['content']) and $searchField == "content") continue;

        // Filter: createdon and editedon are not searched directly
        if ($searchField == "createdon" or $searchField == "editedon") continue;

        // get SQL WHERE else continue
        if ($search['string'] != "ALL") {
            $sqlWhere = getSqlWhere($search['string'], $searchField, $searchOptions);
            if (!$sqlWhere) continue;
        }

        // complete SQL query
        $sql = "SELECT $sqlSelection FROM $dbTable $sqlWhere";

        // query DB via MODx DB API
        $result = $modx->db->query($sql);

        // get rows
        while ($row = $modx->db->getRow($result)) {
            // check created date range
            if ($row['createdon'] < $searchOptions['createdon_start_time'] or $row['createdon'] > $searchOptions['createdon_end_time']) continue;

            // check edited date range
            if ($row['editedon'] < $searchOptions['editedon_start_time'] or $row['editedon'] > $searchOptions['editedon_end_time']) continue;

            $id = $row['id'];

            // checkParents
            $parents = getAllParents($id);
            if (checkparents($parentsFilter, $parents)) {
                // save results in our results array
                if (!isset($searchResultsArray[$id]['found_in'])) $searchResultsArray[$id]['found_in'] = '';
                $searchResultsArray[$id]['id'] = $id;
                $searchResultsArray[$id]['pagetitle'] = $row['pagetitle'];
                $searchResultsArray[$id]['longtitle'] = $row['longtitle'];
                $searchResultsArray[$id]['createdon'] = $row['createdon'];
                $searchResultsArray[$id]['editedon'] = $row['editedon'];
                $searchResultsArray[$id]['published'] = $row['published'];
                $searchResultsArray[$id]['hidemenu'] = $row['hidemenu'];
                $searchResultsArray[$id]['found_in'] .= ", " . ucfirst($searchField);
                $searchResultsArray[$id]['parentsArray'] = $parents;

                // replace
                if ($searchOptions['replace_mode'] and $searchField != "id") replace($search['string'], $searchOptions['replace'], $id, $searchField, $row[$searchField], $dbTable, $searchOptions);
            }
        }

    }

    // search in TVs if required
    if (!empty($searchOptions['tvs']) and $search['string'] != "ALL") {
        $TV_Names = array();
        $tableTV_Names = $modx->getFullTableName("site_tmplvars");
        $tableTV_Content = $modx->getFullTableName("site_tmplvar_contentvalues");

        // get SQL WHERE
        $sqlWhere = getSqlWhere($search['string'], 'value', $searchOptions);

        // complete SQL query
        $sqlTVNames = "SELECT id, name FROM $tableTV_Names";
        $sqlTVContent = "SELECT contentid, value, tmplvarid, id FROM $tableTV_Content $sqlWhere";

        // query DB via MODx DB API
        $resultTVNames = $modx->db->query($sqlTVNames);
        $resultTVContent = $modx->db->query($sqlTVContent);

        // get rows TV names
        while ($row = $modx->db->getRow($resultTVNames)) {
            $id = $row['id'];
            $name = $row['name'];

            $TV_Names[$id]['id'] = $id;
            $TV_Names[$id]['name'] = $name;
        }

        // get rows TV content
        while ($row = $modx->db->getRow($resultTVContent)) {
            $id = $row['contentid'];

            // checkParents
            $parents = getAllParents($id);
            if (checkparents($parentsFilter, $parents)) {
                $TV_varID = $row['tmplvarid'];
                $TV_ID = $row['id'];
                // getDocument() skips unpublished/deleted documents (returns false)
                $document = dfGetDocument($id);
                if (!$document) continue;

                // check created date range
                if ($document['createdon'] < $searchOptions['createdon_start_time'] or $document['createdon'] > $searchOptions['createdon_end_time']) continue;

                // check edited date range
                if ($document['editedon'] < $searchOptions['editedon_start_time'] or $document['editedon'] > $searchOptions['editedon_end_time']) continue;

                // save results in our results array
                if (!isset($searchResultsArray[$id]['found_in'])) $searchResultsArray[$id]['found_in'] = '';
                if (!isset($searchResultsArray[$id]['parentsArray'])) $searchResultsArray[$id]['parentsArray'] = $parents;
                $searchResultsArray[$id]['id'] = $id;
                $searchResultsArray[$id]['pagetitle'] = $document['pagetitle'];
                $searchResultsArray[$id]['longtitle'] = $document['longtitle'];
                $searchResultsArray[$id]['published'] = $document['published'];
                $searchResultsArray[$id]['hidemenu'] = $document['hidemenu'];
                $searchResultsArray[$id]['createdon'] = $document['createdon'];
                $searchResultsArray[$id]['editedon'] = $document['editedon'];
                $searchResultsArray[$id]['found_in'] .= ", tv_" . (isset($TV_Names[$TV_varID]['name']) ? $TV_Names[$TV_varID]['name'] : $TV_varID);

                // replace
                if ($searchOptions['replace_mode']) replace($search['string'], $searchOptions['replace'], $TV_ID, 'value', $row['value'], $tableTV_Content, $searchOptions);
            }
        }
    }

    return $searchResultsArray;
}

function getResourcesResults($area, $search, $searchOptions)
{
    global $modx;

    $searchResultsArray = array();
    $sqlWhere = '';

    // determine DB tables
    $dbShortTableArray['Templates'] = "site_templates";
    $dbShortTableArray['TVs'] = "site_tmplvars";
    $dbShortTableArray['Chunks'] = "site_htmlsnippets";
    $dbShortTableArray['Snippets'] = "site_snippets";
    $dbShortTableArray['Plugins'] = "site_plugins";
    $dbShortTableArray['Modules'] = "site_modules";
    $dbShortTable = $dbShortTableArray[$area];

    // determine SQL data selection
    $sqlSelectionArray['Templates'] = "id, templatename, description, content";
    $sqlSelectionArray['TVs'] = "id, name, description, type, elements, display, display_params, default_text";
    $sqlSelectionArray['Chunks'] = "id, name, description, snippet";
    $sqlSelectionArray['Snippets'] = "id, name, description, snippet, properties, moduleguid";
    $sqlSelectionArray['Plugins'] = "id, name, description, plugincode, properties, moduleguid";
    $sqlSelectionArray['Modules'] = "id, name, description, modulecode, properties, guid, resourcefile";
    $sqlSelection = $sqlSelectionArray[$area];

    // set search fields
    $searchFieldArray = explode(", ", $sqlSelection);

    // search in all defined fields
    $dbTable = $modx->getFullTableName($dbShortTable);
    foreach ($searchFieldArray as $searchField) {
        // Filter: Check where to search in and where to skip
        if (empty($searchOptions['resources_id']) and $searchField == "id") continue;
        if (empty($searchOptions['resources_name']) and ($searchField == "name" or $searchField == "templatename")) continue;
        if (empty($searchOptions['resources_description']) and $searchField == "description") continue;
        if (empty($searchOptions['resources_other']) and $searchField != "id" and $searchField != "name" and $searchField != "templatename" and $searchField != "description") continue;

        // get SQL WHERE else continue
        if ($search['string'] != "ALL") {
            $sqlWhere = getSqlWhere($search['string'], $searchField, $searchOptions);
            if (!$sqlWhere) continue;
        }

        // complete SQL query
        $sql = "SELECT $sqlSelection FROM $dbTable $sqlWhere";

        // query DB via MODx DB API
        $result = $modx->db->query($sql);

        // get rows
        while ($row = $modx->db->getRow($result)) {
            $id = $row['id'];

            // save results in our results array
            if (!isset($searchResultsArray[$id]['found_in'])) $searchResultsArray[$id]['found_in'] = '';
            foreach ($searchFieldArray as $searchFieldStore) {
                $searchResultsArray[$id][$searchFieldStore] = isset($row[$searchFieldStore]) ? $row[$searchFieldStore] : '';
            }
            $searchResultsArray[$id]['found_in'] .= ", " . ucfirst($searchField);

            // replace
            if ($searchOptions['replace_mode'] and $searchField != "id") replace($search['string'], $searchOptions['replace'], $id, $searchField, $row[$searchField], $dbTable, $searchOptions);

        }
    }

    return $searchResultsArray;
}

function replace($searchString, $replaceString, $id, $searchFieldName, $searchFieldString, $table, $searchOptions = null)
{
    global $modx;

    // the module runs inside a function in Evo (evalModule): the old
    // "global $searchOptions" was always empty, so the replace was always
    // case-insensitive. The options are now passed explicitly.
    if (!is_array($searchOptions)) {
        $searchOptions = isset($GLOBALS['searchOptions']) && is_array($GLOBALS['searchOptions']) ? $GLOBALS['searchOptions'] : array();
    }

    // take care of case _in_sensitive searches and do the PHP string replace
    if (!empty($searchOptions['case_sensitive'])) $searchFieldStringReplaced = str_replace($searchString, $replaceString, $searchFieldString);
    else $searchFieldStringReplaced = str_ireplace($searchString, $replaceString, $searchFieldString);

    $searchFieldStringReplaced = $modx->db->escape((string)$searchFieldStringReplaced);

    // update Database
    $replaceResult = $modx->db->update($searchFieldName . ' = "' . $searchFieldStringReplaced . '"', $table, 'id = "' . (int)$id . '"');

    return $replaceResult;
}

function getSqlWhere($searchString, $searchField, $searchOptions)
{
    global $modx;

    // prepare SQL Query
    $sqlWhere = $modx->db->escape($searchString);

    // take care of ID search
    if ($searchField == 'id' and is_numeric($searchString)) return 'WHERE ' . $searchField . '=' . $searchString;
    else if ($searchField == 'id') return false;

    // take care of regular expressions
    if (!empty($searchOptions['regular_expression'])) return 'WHERE ' . $searchField . ' REGEXP "' . $sqlWhere . '"';

    // take care of case sensitive search
    if (!empty($searchOptions['case_sensitive'])) $caseSensitiveSQL = "BINARY";
    else $caseSensitiveSQL = "";

    // take care of AND NOT
    $sqlWhere = str_replace(" AND NOT ", " NOT ", $sqlWhere);

    // put together the SQL
    $sqlWhere = ' ' . $caseSensitiveSQL . ' ' . $searchField . ' LIKE "%' . $sqlWhere . '%"';

    // take care of ANDs
    $sqlWhere = str_replace(' AND ', '%" AND $searchField LIKE "%', $sqlWhere);
    // take care of ANDs some possible problems with AND
    $sqlWhere = str_replace('"%AND ', '"%', $sqlWhere);
    $sqlWhere = str_replace('"% AND ', '"%', $sqlWhere);
    $sqlWhere = str_replace(' AND%"', '%"', $sqlWhere);
    $sqlWhere = str_replace(' AND %"', '%"', $sqlWhere);

    // take care of ORs
    $sqlWhere = str_replace(' OR ', '%" OR $searchField LIKE "%', $sqlWhere);
    // take care of ANDs some possible problems with OR
    $sqlWhere = str_replace('"%OR ', '"%', $sqlWhere);
    $sqlWhere = str_replace('"% OR ', '"%', $sqlWhere);
    $sqlWhere = str_replace(' OR%"', '%"', $sqlWhere);
    $sqlWhere = str_replace(' OR %"', '%"', $sqlWhere);

    // take care of NOTs
    $sqlWhere = str_replace(' NOT ', '%" AND NOT $searchField LIKE "%', $sqlWhere);

    // take care of the results limit
    $limit = '';
    if (!empty($searchOptions['entries_50'])) {
        $limit = ' LIMIT 50';
    } else if (!empty($searchOptions['entries_100'])) {
        $limit = ' LIMIT 100';
    }
    $sqlWhere .= $limit;

    return 'WHERE ' . $sqlWhere;
}

function checkparents($searchParentsArray, $parents)
{
    // return if there are no parents
    if (!$searchParentsArray) return true;

    // check if the result document is within the searched parents and if so return true
    foreach ($searchParentsArray as $searchParent) if (isset($parents[$searchParent])) return true;

    // otherwise ...
    return false;
}

function getAllParents($id)
{
    global $modx;

    // go up document tree
    $parents = array();
    while ($document = $modx->getParent($id)) {
        $id = $document['id'];
        $parents[$id] = $id;
    }

    // don't forget the root parent
    $parents[0] = 0;

    return $parents;
}

function printDocumentBranch($parentsArray)
{
    global $modx;

    // print Site
    $output = '
    &gt; <a href="index.php?a=2">' . $modx->config['site_name'] . ' (0)</a>';

    if (is_array($parentsArray)) {
        // reverse branch array create output
        $parentsArray = array_reverse($parentsArray);

        foreach ($parentsArray as $id) {
            $urlEdit = "index.php?a=27&amp;id=" . $id;

            // print parents
            if ($id > 0) {
                $document = dfGetDocument($id);
                if (!$document) continue;
                $output .= '
                &gt; <a href="' . $urlEdit . '" target="main" title="[+lang.edit+]">' . $document['pagetitle'] . ' (' . $id . ')</a>';
            }
        }
    }

    return $output;
}

// Read a document also when unpublished or deleted ($modx->getDocument()
// returns false for those): DocFinder searches the whole site_content table.
function dfGetDocument($id)
{
    global $modx;
    static $cache = array();
    $id = (int)$id;
    if (!array_key_exists($id, $cache)) {
        $rs = $modx->db->select('id, pagetitle, longtitle, published, hidemenu, createdon, editedon', $modx->getFullTableName('site_content'), 'id=' . $id);
        $row = $modx->db->getRow($rs);
        $cache[$id] = is_array($row) ? $row : false;
    }
    return $cache[$id];
}

function printHistory($type)
{
    // print select box start
    $output = array('<select id="' . $type . '_history" onchange="$(\'' . $type . 'string\').value=$(\'' . $type . '_history\').value;triggerSubmitButtons();">');

    if (isset($_SESSION[$type . '_history'])) {
        // get and unique history
        $historyArray = explode(";", $_SESSION[$type . '_history']);
        $historyArray = array_unique($historyArray);

        // build new history
        $newhistoryString = '';
        foreach ($historyArray as $entry) {
            if ($entry == "") {
                continue;
            };
            $newhistoryString .= ";" . $entry;
        }

        // save new history string
        $_SESSION[$type . '_history'] = $newhistoryString;

        // output
        $output[] = '<option value="">[+lang.' . $type . '_history_filled+]</option>';

        foreach ($historyArray as $entry) {
            $entry = htmlspecialchars($entry, ENT_QUOTES, "UTF-8");
            if ($entry == "") {
                continue;
            };
            $output[] = '<option value="' . $entry . '">' . $entry . '</option>';
        }
    } else {
        $output[] = '<option value="">[+lang.' . $type . '_history_empty+]</option>';
    }

    // print select box end
    $output[] = '</select>';
    return implode("\n", $output);
}

?>