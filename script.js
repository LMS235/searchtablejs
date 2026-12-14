/**
 * DokuWiki Plugin searchtablejs
 *
 * Adds a filter field above tables: only the rows that contain the entered text are shown.
 *
 * Originally written by Robert Henjes (http://www.rhenjes.de), code partly copied from
 * http://www.vonloesch.de/node/23
 *
 * @license GPL 3 (https://www.gnu.org/licenses/gpl-3.0.html)
 */

/* global jQuery, JSINFO, LANG */

var searchtable = {

    /** Milliseconds between the last key stroke and filtering */
    delay: 150,

    /**
     * Returns a setting of the plugin (set by action.php in JSINFO)
     *
     * @param {string} key
     * @return {boolean}
     */
    conf: function (key) {
        var conf = (typeof JSINFO === 'object' && JSINFO) ? JSINFO.plugin_searchtablejs : null;
        return !!(conf && conf[key]);
    },

    /**
     * Returns a translated string (lang/<code>/lang.php, $lang['js'])
     *
     * @param {string} key
     * @param {string} fallback English text if the translations are not loaded
     * @return {string}
     */
    lang: function (key, fallback) {
        var lang = (typeof LANG === 'object' && LANG && LANG.plugins) ? LANG.plugins.searchtablejs : null;
        return (lang && lang[key]) ? lang[key] : fallback;
    },

    /**
     * Splits the input into the lower case terms that must all be found in a row
     *
     * Default: the whole input is one term (phrase), like in former versions.
     * Option multiword: every word is a term, "quoted text" is one term.
     *
     * @param {string} value input of the filter field
     * @param {boolean} multiword
     * @return {string[]} no terms: every row matches
     */
    terms: function (value, multiword) {
        var terms = [];
        var re = /"([^"]*)"?|(\S+)/g;
        var match;

        value = value.toLowerCase();
        if (!multiword) {
            return value === '' ? terms : [value];
        }
        while ((match = re.exec(value)) !== null) {
            var term = match[1] !== undefined ? match[1] : match[2];
            if (term !== '') {
                terms.push(term);
            }
        }
        return terms;
    },

    /**
     * Returns the rows of a table that can be filtered, grouped by rowspan
     *
     * Header rows are never filtered: the rows in <thead> or, if the table has no <thead>,
     * the first row (like in former versions). Rows that are connected by a cell with
     * rowspan are one group, they are shown or hidden together, so the layout stays intact.
     * The lower case text of every group is read once and cached at the table, filtering
     * then does not read the DOM again.
     *
     * @param {HTMLTableElement} table
     * @return {{rows: HTMLTableRowElement[], text: string}[]}
     */
    groups: function (table) {
        var rows = table.rows;
        var cache = jQuery.data(table, 'searchtable');
        if (cache && cache.length === rows.length) {
            return cache.groups;
        }

        var groups = [];
        var group = null;
        var groupEnd = -1;
        for (var r = table.tHead ? 0 : 1; r < rows.length; r++) {
            var row = rows[r];
            var section = row.parentNode.nodeName;
            if (section === 'THEAD' || section === 'TFOOT') {
                continue;
            }

            if (!group || r > groupEnd) {
                group = {rows: [], text: ''};
                groups.push(group);
                groupEnd = r;
            }

            var texts = [];
            for (var c = 0; c < row.cells.length; c++) {
                var cell = row.cells[c];
                // rowSpan 0 spans the rest of the table section
                var cellEnd = cell.rowSpan === 0 ? rows.length - 1 : r + cell.rowSpan - 1;
                if (cellEnd > groupEnd) {
                    groupEnd = cellEnd;
                }
                texts.push(cell.textContent);
            }
            group.rows.push(row);
            // cells are separated by a line break, so a search never matches across cells
            group.text += (group.text ? '\n' : '') + texts.join('\n').toLowerCase();
        }

        jQuery.data(table, 'searchtable', {length: rows.length, groups: groups});
        return groups;
    },

    /**
     * Shows the rows of a table that contain all terms and hides the others
     *
     * @param {HTMLTableElement} table
     * @param {string[]} terms lower case
     * @return {{shown: number, total: number}} number of filterable rows
     */
    filterTable: function (table, terms) {
        var groups = searchtable.groups(table);
        var result = {shown: 0, total: 0};

        for (var g = 0; g < groups.length; g++) {
            var group = groups[g];
            var match = true;
            for (var t = 0; t < terms.length && match; t++) {
                match = group.text.indexOf(terms[t]) !== -1;
            }

            var display = match ? '' : 'none';
            for (var r = 0; r < group.rows.length; r++) {
                // write only on change, unchanged rows cause no style recalculation
                if (group.rows[r].style.display !== display) {
                    group.rows[r].style.display = display;
                }
            }
            result.total += group.rows.length;
            if (match) {
                result.shown += group.rows.length;
            }
        }
        return result;
    },

    /**
     * Filters all tables in a searchtable container with the input of its filter field
     *
     * @param {HTMLElement} container div.searchtable
     * @param {boolean} [multiword] default: plugin setting
     */
    filterContainer: function (container, multiword) {
        var input = jQuery(container).find('input.searchtable')[0];
        if (!input) {
            return;
        }
        if (multiword === undefined) {
            multiword = searchtable.conf('multiword');
        }

        var terms = searchtable.terms(input.value, multiword);
        var shown = 0;
        var total = 0;
        jQuery(container).find('table').each(function () {
            var result = searchtable.filterTable(this, terms);
            shown += result.shown;
            total += result.total;
        });

        var $count = jQuery(container).find('span.searchtable_count').first();
        if ($count.length) {
            // only shown while filtering, so an unfiltered page looks like before
            $count.text(terms.length ? searchtable.lang('count', '{shown} of {total} rows')
                .replace('{shown}', String(shown))
                .replace('{total}', String(total)) : '');
        }
    },

    /**
     * Connects the filter field of a searchtable container
     *
     * @param {HTMLElement} container div.searchtable
     */
    init: function (container) {
        var $container = jQuery(container);
        var $form = $container.find('form.searchtable').first();
        var $input = $form.find('input.searchtable').first();
        var timeout = null;

        if (!$input.length || $container.data('searchtableInit')) {
            return;
        }
        $container.data('searchtableInit', true);

        if (searchtable.conf('showcount')) {
            jQuery('<span class="searchtable_count" aria-live="polite"></span>').appendTo($form);
        }

        // Enter must not submit the form (reloading the page)
        $form.on('submit', function (e) {
            e.preventDefault();
            window.clearTimeout(timeout);
            searchtable.filterContainer(container);
        });

        // "input" also covers paste, cut and clearing the field
        $input.on('input', function () {
            window.clearTimeout(timeout);
            timeout = window.setTimeout(function () {
                searchtable.filterContainer(container);
            }, searchtable.delay);
        });

        // a value restored by the browser (back button) is applied
        if ($input.val() !== '') {
            searchtable.filterContainer(container);
        }
    },

    /**
     * Option alltables: adds a filter field to every table in the page content
     *
     * Not to tables in <searchtable> (they have one) or <nosearchtable>, and not to tables of
     * the template outside the page content (e.g. sidebar).
     */
    addToAllTables: function () {
        jQuery('div.dokuwiki div.page table.inline').each(function () {
            var $table = jQuery(this);
            if ($table.closest('div.searchtable, div.nosearchtable').length) {
                return;
            }

            // DokuWiki wraps tables in div.table (horizontal scrolling)
            var $wrap = $table.parent('div.table');
            if (!$wrap.length) {
                $wrap = $table;
            }

            var $container = jQuery('<div class="searchtable"></div>');
            var $form = jQuery('<form class="searchtable" action="#"></form>');
            var $label = jQuery('<label></label>').text(searchtable.lang('filter', 'Filter:') + ' ');
            jQuery('<input class="searchtable" name="filtertable" type="text" autocomplete="off">').appendTo($label);
            $label.appendTo($form);

            $wrap.before($container);
            $container.append($form).append($wrap);
        });
    },

    /**
     * Filters the first table in the container with the id like before (phrase search)
     *
     * Kept for pages cached by former versions (onkeyup="searchtable.filterall(this, 'id')").
     *
     * @param {HTMLInputElement} term filter field
     * @param {string} _id id of the container
     */
    filterall: function (term, _id) {
        searchtable.filterTable(searchtable.getTableByID(_id), searchtable.terms(term.value, false));
    },

    /**
     * Filters the first table in the container with the id, all words must be found
     *
     * Kept for compatibility with former versions.
     *
     * @param {HTMLInputElement} phrase filter field
     * @param {string} _id id of the container
     */
    filterwords: function (phrase, _id) {
        searchtable.filterTable(searchtable.getTableByID(_id), searchtable.terms(phrase.value, true));
    },

    /**
     * Filters the first table in the container with the id by one column
     *
     * Kept for compatibility with former versions.
     *
     * @param {HTMLInputElement} term filter field
     * @param {string} _id id of the container
     * @param {number} cellNr column index
     */
    filtersingle: function (term, _id, cellNr) {
        var search = term.value.toLowerCase();
        var table = searchtable.getTableByID(_id);
        for (var r = 1; r < table.rows.length; r++) {
            var cell = table.rows[r].cells[cellNr];
            var text = cell ? cell.textContent.toLowerCase() : '';
            table.rows[r].style.display = text.indexOf(search) !== -1 ? '' : 'none';
        }
    },

    /**
     * Returns the first table in the element with the id
     *
     * Kept for compatibility with former versions.
     *
     * @param {string} _id
     * @return {HTMLTableElement}
     */
    getTableByID: function (_id) {
        return document.getElementById(_id).getElementsByTagName('table')[0];
    }
};

jQuery(function () {
    if (searchtable.conf('alltables')) {
        searchtable.addToAllTables();
    }
    jQuery('div.searchtable').each(function () {
        searchtable.init(this);
    });
});
