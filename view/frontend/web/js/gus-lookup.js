/**
 * Adds a "Fetch from GUS" button next to VAT/NIP fields and fills in the
 * company name + address fields of the checkout form.
 *
 * Two checkout front ends are supported through small adapters:
 *  - Magento's stock Knockout checkout, where every address renders its own
 *    <form> and the fields carry plain `name` attributes ("vat_id", "company",
 *    "street[0]", …); its `value` bindings read the native `change` event.
 *  - Kkkonrad_Fastcheckout, where Magewire binds fields with `wire:model` and
 *    mirrors them locally via native `input`/`change` events (`data-wire-field`
 *    marks each bound element).
 *
 * Deliberately framework-agnostic (no RequireJS/Knockout/Alpine dependency):
 * setting `.value` through the native setter and dispatching the events both
 * checkouts already listen for is enough, which keeps this script decoupled
 * from either checkout's internals.
 */
(function () {
    'use strict';

    var REGION_RETRY_INTERVAL = 100;
    var REGION_RETRY_LIMIT = 20;

    // Fastcheckout's `data-wire-field` names, keyed by the canonical field names
    // used below. The billing address repeats them behind a "billing" prefix.
    var WIRE_FIELDS = {
        vat: 'vatId',
        company: 'company',
        street: 'street1',
        city: 'city',
        postcode: 'postcode',
        country: 'countryId',
        region: 'regionId'
    };

    // The same fields as rendered by Magento_Ui form elements in the stock checkout.
    var STOCK_FIELDS = {
        vat: 'vat_id',
        company: 'company',
        street: 'street[0]',
        city: 'city',
        postcode: 'postcode',
        country: 'country_id',
        region: 'region_id'
    };

    function wireSelector(prefix, name) {
        var key = prefix ? prefix + name.charAt(0).toUpperCase() + name.slice(1) : name;
        return '[data-wire-field="' + key + '"]';
    }

    function nameSelector(name) {
        return '[name="' + name + '"]';
    }

    /**
     * Fastcheckout renders shipping and billing into a single page-level form,
     * told apart by the "billing" prefix on the field name.
     */
    var fastcheckoutAdapter = {
        findContexts: function () {
            var contexts = [];

            ['', 'billing'].forEach(function (prefix) {
                var vatInput = document.querySelector(wireSelector(prefix, WIRE_FIELDS.vat));
                if (!vatInput) {
                    return;
                }
                contexts.push({
                    vatInput: vatInput,
                    getField: function (key) {
                        return document.querySelector(wireSelector(prefix, WIRE_FIELDS[key]));
                    }
                });
            });

            return contexts;
        }
    };

    /**
     * The stock checkout renders one <form> per address — the shipping form plus
     * a billing form for each payment method — so a VAT field's own form scopes
     * exactly the fields that belong with it. The form is resolved on every
     * lookup because Knockout re-renders fields as sections open and close.
     */
    var stockCheckoutAdapter = {
        findContexts: function () {
            var vatInputs = document.querySelectorAll(nameSelector(STOCK_FIELDS.vat));

            return Array.prototype.map.call(vatInputs, function (vatInput) {
                return {
                    vatInput: vatInput,
                    getField: function (key) {
                        var form = vatInput.closest('form');

                        return form ? form.querySelector(nameSelector(STOCK_FIELDS[key])) : null;
                    }
                };
            });
        }
    };

    var ADAPTERS = [fastcheckoutAdapter, stockCheckoutAdapter];

    function readConfig() {
        var node = document.getElementById('kkkonrad-gus-config');
        if (!node) {
            return null;
        }
        try {
            return JSON.parse(node.textContent);
        } catch (e) {
            return null;
        }
    }

    function setValue(el, value) {
        if (!el || value === undefined || value === null || value === '') {
            return false;
        }
        var isSelect = el.tagName === 'SELECT';
        var nativeSetter = Object.getOwnPropertyDescriptor(
            isSelect ? window.HTMLSelectElement.prototype : window.HTMLInputElement.prototype,
            'value'
        );
        if (nativeSetter && nativeSetter.set) {
            nativeSetter.set.call(el, value);
        } else {
            el.value = value;
        }

        // Fastcheckout mirrors on `input`, Knockout's value binding reads on
        // `change`, and Fastcheckout's `wire:model.blur` fields commit on `blur`.
        ['input', 'change', 'blur'].forEach(function (type) {
            el.dispatchEvent(new Event(type, { bubbles: true }));
        });

        return true;
    }

    function normalizeNip(raw) {
        return (raw || '').replace(/[^0-9]/g, '');
    }

    function normalizeLabel(text) {
        return (text || '').trim().toLowerCase();
    }

    function createStatusEl() {
        var status = document.createElement('span');
        status.className = 'kkkonrad-gus-status';
        return status;
    }

    function setStatus(statusEl, text, isError) {
        statusEl.textContent = text || '';
        statusEl.classList.toggle('kkkonrad-gus-status--error', !!isError);
    }

    /**
     * GUS reports the voivodeship by name ("MAZOWIECKIE") while both checkouts
     * store the numeric region id, so the option is matched on its label.
     */
    function selectRegionByLabel(select, voivodeship) {
        var wanted = normalizeLabel(voivodeship);
        var match = Array.prototype.filter.call(select.options, function (option) {
            return option.value !== '' && normalizeLabel(option.textContent) === wanted;
        })[0];

        return match ? setValue(select, match.value) : false;
    }

    /**
     * Both checkouts repopulate the region select asynchronously once the country
     * changes (Knockout swaps the options, Magewire re-renders the fragment), so
     * the field is re-resolved and retried until the voivodeship shows up.
     */
    function applyRegion(context, voivodeship, attempt) {
        var select = context.getField('region');

        if (select && select.tagName === 'SELECT' && selectRegionByLabel(select, voivodeship)) {
            return;
        }
        if (attempt < REGION_RETRY_LIMIT) {
            window.setTimeout(function () {
                applyRegion(context, voivodeship, attempt + 1);
            }, REGION_RETRY_INTERVAL);
        }
    }

    function applyCompanyData(context, data, config) {
        if (config.autoFillCompany) {
            setValue(context.getField('company'), data.name);
        }
        setValue(context.getField('street'), data.street_line);
        setValue(context.getField('city'), data.city);
        setValue(context.getField('postcode'), data.postcode);

        var countryEl = context.getField('country');
        if (config.setCountryPl && countryEl && countryEl.querySelector('option[value="PL"]')) {
            setValue(countryEl, 'PL');
        }

        // A Polish voivodeship is only meaningful once the address is Polish; if
        // the shopper kept another country, its region list has nothing to match.
        if (data.voivodeship && countryEl && countryEl.value === 'PL') {
            applyRegion(context, data.voivodeship, 0);
        }
    }

    function lookup(context, button, statusEl, config) {
        var nip = normalizeNip(context.vatInput.value);
        if (nip.length !== 10) {
            setStatus(statusEl, config.labels.invalidNip, true);
            return;
        }

        button.disabled = true;
        var originalLabel = button.textContent;
        button.textContent = config.labels.loading;
        setStatus(statusEl, '', false);

        fetch(config.ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nip: nip }),
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (json) {
                if (json && json.success && json.data) {
                    applyCompanyData(context, json.data, config);
                    setStatus(statusEl, '', false);
                } else {
                    setStatus(statusEl, (json && json.message) || config.labels.invalidNip, true);
                }
            })
            .catch(function () {
                setStatus(statusEl, config.labels.invalidNip, true);
            })
            .finally(function () {
                button.disabled = false;
                button.textContent = originalLabel;
            });
    }

    function attachButton(context, config) {
        var vatInput = context.vatInput;
        if (vatInput.dataset.kkkonradGusInit) {
            return;
        }
        vatInput.dataset.kkkonradGusInit = '1';

        var wrapper = document.createElement('div');
        wrapper.className = 'kkkonrad-gus-lookup';

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'kkkonrad-gus-lookup__button';
        button.textContent = config.labels.button;

        var statusEl = createStatusEl();

        button.addEventListener('click', function () {
            lookup(context, button, statusEl, config);
        });

        wrapper.appendChild(button);
        wrapper.appendChild(statusEl);
        vatInput.insertAdjacentElement('afterend', wrapper);
    }

    function scan(config) {
        ADAPTERS.forEach(function (adapter) {
            adapter.findContexts().forEach(function (context) {
                attachButton(context, config);
            });
        });
    }

    function init() {
        var config = readConfig();
        if (!config) {
            return;
        }

        scan(config);

        var debounce = null;
        var observer = new MutationObserver(function () {
            window.clearTimeout(debounce);
            debounce = window.setTimeout(function () {
                scan(config);
            }, 150);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
