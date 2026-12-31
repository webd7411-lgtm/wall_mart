<style>
    .pqa-kebab {
        width: 34px; height: 34px; border-radius: 9px; border: 1px solid #cbd5e1;
        background: #fff; color: #475569; display: inline-flex; align-items: center;
        justify-content: center; vertical-align: middle; cursor: pointer; transition: all .15s;
    }
    .pqa-kebab:hover { background: #eef2ff; border-color: #818cf8; color: #4338ca; }
    .pqa-menu {
        position: fixed; z-index: 1070; display: none; min-width: 215px;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        box-shadow: 0 18px 45px rgba(15, 23, 42, .2); padding: 6px;
    }
    .pqa-menu-item {
        display: flex; align-items: center; gap: 10px; width: 100%; border: 0;
        background: transparent; padding: 9px 11px; border-radius: 8px;
        font-size: .84rem; font-weight: 600; color: #334155; text-align: left;
        cursor: pointer; transition: background .12s;
    }
    .pqa-menu-item:hover { background: #f1f5f9; color: #0f172a; }
    .pqa-menu-item i { width: 17px; text-align: center; font-size: .82rem; }
    .pqa-menu-item.danger { color: #dc2626; }
    .pqa-menu-item.danger:hover { background: #fef2f2; }
    .pqa-menu-item.warn { color: #b45309; }
    .pqa-menu-item.warn:hover { background: #fffbeb; }
    .pqa-menu-item.success { color: #059669; }
    .pqa-menu-item.success:hover { background: #ecfdf5; }
    .pqa-menu-sep { height: 1px; background: #f1f5f9; margin: 4px 6px; }

    .pqa-modal .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 60px rgba(15,23,42,.3); }
    .pqa-modal .modal-header { background: linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); color: #fff; border: 0; padding: 15px 20px; }
    .pqa-modal .modal-header .modal-title { font-weight: 800; font-size: 1rem; }
    .pqa-modal .modal-header .close { color: #fff; opacity: .85; text-shadow: none; }
    .pqa-modal .modal-body { padding: 20px; background: #f8fafc; }
    .pqa-modal .modal-footer { background: #fff; border-top: 1px solid #e2e8f0; padding: 12px 20px; }
    .pqa-label { display: block; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin-bottom: 5px; }
    .pqa-input { width: 100%; border: 1.5px solid #cbd5e1; border-radius: 9px; padding: 8px 11px; font-size: .86rem; color: #0f172a; background: #fff; outline: none; }
    .pqa-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.12); }
    .pqa-info-box { background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 10px; padding: 10px 13px; font-size: .82rem; color: #3730a3; margin-bottom: 14px; }
    .pqa-error { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 9px; padding: 9px 12px; font-size: .8rem; margin-bottom: 12px; display: none; }
    .pqa-recipe-row { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(85px, .7fr) minmax(85px, .7fr) 36px; gap: 8px; align-items: center; margin-bottom: 8px; }
    .pqa-icon-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #fecaca; background: #fff; color: #dc2626; cursor: pointer; }
    .pqa-icon-btn:hover { background: #fef2f2; }
    .pqa-summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .pqa-summary-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 13px; }
    .pqa-summary-val { font-weight: 800; font-size: 1.05rem; color: #0f172a; }
    .pqa-summary-lbl { font-size: .68rem; font-weight: 700; text-transform: uppercase; color: #64748b; }
    .pqa-history-table th { background: #fff; font-size: .68rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; white-space: nowrap; }
    .pqa-history-table td { font-size: .82rem; vertical-align: middle; }
</style>

{{-- Floating three-dot action menu --}}
<div id="pqaMenu" class="pqa-menu">
    <button type="button" class="pqa-menu-item" data-action="toggle">
        <i class="fas fa-ban"></i><span>Inactive</span>
    </button>
    <button type="button" class="pqa-menu-item warn" data-action="offer">
        <i class="fas fa-tags"></i><span>Offer</span>
    </button>
    <button type="button" class="pqa-menu-item" data-action="adjust">
        <i class="fas fa-sliders-h"></i><span>Stock Adjustment</span>
    </button>
    <button type="button" class="pqa-menu-item" data-action="recipe">
        <i class="fas fa-blender"></i><span>Add Recipes</span>
    </button>
    <button type="button" class="pqa-menu-item" data-action="history">
        <i class="fas fa-history"></i><span>History</span>
    </button>
    <div class="pqa-menu-sep"></div>
    <button type="button" class="pqa-menu-item danger" data-action="waste">
        <i class="fas fa-trash-alt"></i><span>Waste</span>
    </button>
</div>

{{-- OFFER MODAL --}}
<div class="modal fade pqa-modal" id="pqaOfferModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tags me-2"></i>Offer / Discount — <span id="pqaOfferProductName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="pqa-error" id="pqaOfferError"></div>
                <div class="pqa-info-box">
                    Original Sale Price: <strong>Rs. <span id="pqaOfferBasePrice">0.00</span></strong>
                    <input type="hidden" id="pqaOfferBase" value="0">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="pqa-label">Discount %</label>
                        <input type="number" step="0.01" min="0" max="100" class="pqa-input" id="pqaOfferPercent" value="0">
                    </div>
                    <div class="col-6">
                        <label class="pqa-label">Discount Amount (Rs.)</label>
                        <input type="number" step="0.01" min="0" class="pqa-input" id="pqaOfferAmount" value="0">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="pqa-label">Total Discount</label>
                        <div class="pqa-input" style="background:#fff;font-weight:700;">Rs. <span id="pqaOfferTotal">0.00</span></div>
                    </div>
                    <div class="col-6">
                        <label class="pqa-label">Final Price</label>
                        <div class="pqa-input" style="background:#ecfdf5;font-weight:800;color:#059669;">Rs. <span id="pqaOfferFinal">0.00</span></div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="pqa-label">Status</label>
                        <select class="pqa-input" id="pqaOfferStatus">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="pqa-label">Offer Date</label>
                        <input type="date" class="pqa-input" id="pqaOfferDate">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm px-3" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" id="pqaOfferSave" style="background:#4f46e5;border:0;">Save Offer</button>
            </div>
        </div>
    </div>
</div>

{{-- STOCK ADJUSTMENT MODAL --}}
<div class="modal fade pqa-modal" id="pqaStockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-sliders-h me-2"></i>Stock Adjustment — <span id="pqaStockProductName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="pqa-error" id="pqaStockError"></div>
                <div class="pqa-info-box">
                    Current Stock: <strong><span id="pqaStockCurrent">0</span> <span id="pqaStockBaseUnit"></span></strong>
                </div>
                <div class="mb-3" id="pqaStockVariantWrap" style="display:none;">
                    <label class="pqa-label">Variant</label>
                    <select class="pqa-input" id="pqaStockVariant"></select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="pqa-label">New Quantity *</label>
                        <input type="number" step="0.001" min="0" class="pqa-input" id="pqaStockQty" placeholder="0">
                    </div>
                    <div class="col-5">
                        <label class="pqa-label">Unit</label>
                        <select class="pqa-input" id="pqaStockUnit"></select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="pqa-label">Note</label>
                    <input type="text" class="pqa-input" id="pqaStockNote" maxlength="250" placeholder="e.g. physical count correction">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm px-3" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning btn-sm px-4" id="pqaStockSave" style="font-weight:700;">Save Adjustment</button>
            </div>
        </div>
    </div>
</div>

{{-- WASTE MODAL --}}
<div class="modal fade pqa-modal" id="pqaWasteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#dc2626 0%,#991b1b 100%);">
                <h5 class="modal-title"><i class="fas fa-trash-alt me-2"></i>Waste / Damage — <span id="pqaWasteProductName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="pqa-error" id="pqaWasteError"></div>
                <div class="pqa-info-box">
                    Current Stock: <strong><span id="pqaWasteCurrent">0</span> <span id="pqaWasteBaseUnit"></span></strong>
                </div>
                <div class="mb-3" id="pqaWasteVariantWrap" style="display:none;">
                    <label class="pqa-label">Variant</label>
                    <select class="pqa-input" id="pqaWasteVariant"></select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="pqa-label">Waste Quantity *</label>
                        <input type="number" step="0.001" min="0.001" class="pqa-input" id="pqaWasteQty" placeholder="0">
                    </div>
                    <div class="col-5">
                        <label class="pqa-label">Unit</label>
                        <select class="pqa-input" id="pqaWasteUnit"></select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="pqa-label">Reason / Note</label>
                    <input type="text" class="pqa-input" id="pqaWasteNote" maxlength="250" placeholder="e.g. expired, burnt, spilled">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm px-3" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm px-4" id="pqaWasteSave">Save Waste</button>
            </div>
        </div>
    </div>
</div>

{{-- RECIPE MODAL --}}
<div class="modal fade pqa-modal" id="pqaRecipeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-blender me-2"></i>Recipe — <span id="pqaRecipeProductName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="pqa-error" id="pqaRecipeError"></div>
                <input type="hidden" id="pqaRecipeId">
                <div class="row g-2 mb-3">
                    <div class="col-md-8">
                        <label class="pqa-label">Notes</label>
                        <input type="text" class="pqa-input" id="pqaRecipeNotes" maxlength="2000" placeholder="Optional recipe notes">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check mb-1">
                            <input type="checkbox" class="form-check-input" id="pqaRecipeActive" checked>
                            <label class="form-check-label small fw-bold" for="pqaRecipeActive">Recipe Active</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="pqa-label mb-0">Raw Materials / Ingredients</label>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="pqaRecipeAddRow"><i class="fas fa-plus me-1"></i>Add Row</button>
                </div>
                <div id="pqaRecipeRows"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm px-3" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" id="pqaRecipeSave" style="background:#4f46e5;border:0;">Save Recipe</button>
            </div>
        </div>
    </div>
</div>

{{-- HISTORY MODAL --}}
<div class="modal fade pqa-modal" id="pqaHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-history me-2"></i>Sale History — <span id="pqaHistoryProductName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="pqaHistoryBody">
                <div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i> Loading history...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm px-4" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var CSRF = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : @json(csrf_token());
    var ROUTES = {
        offerInfo: @json(route('products.quick.offer.info', ['product' => '__ID__'])),
        offerStore: @json(route('products.quick.offer.store', ['product' => '__ID__'])),
        stockInfo: @json(route('products.quick.stock.info', ['product' => '__ID__'])),
        adjustStock: @json(route('products.quick.adjust_stock', ['product' => '__ID__'])),
        waste: @json(route('products.quick.waste', ['product' => '__ID__'])),
        history: @json(route('products.quick.history', ['product' => '__ID__'])),
        recipeInfo: @json(route('products.quick.recipe.info', ['product' => '__ID__'])),
        recipeStore: @json(route('recipes.store')),
        recipeUpdate: @json(route('recipes.update', ['id' => '__ID__'])),
        toggleActive: @json(route('product.toggle.active', ['id' => '__ID__']))
    };

    function pqaUrl(template, id) {
        return template.replace('__ID__', encodeURIComponent(id));
    }

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function fmtQty(value) {
        var num = parseFloat(value) || 0;
        return num.toLocaleString(undefined, { maximumFractionDigits: 3 });
    }

    function fmtMoney(value) {
        var num = parseFloat(value) || 0;
        return num.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function extractError(data, fallback) {
        if (data && data.errors) {
            var firstKey = Object.keys(data.errors)[0];
            if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                return data.errors[firstKey][0];
            }
        }
        return (data && data.message) ? data.message : fallback;
    }

    function requestJson(url, options) {
        options = options || {};
        var headers = options.headers || {};
        headers['Accept'] = 'application/json';
        headers['X-Requested-With'] = 'XMLHttpRequest';
        headers['X-CSRF-TOKEN'] = CSRF;
        options.headers = headers;
        options.credentials = 'same-origin';

        return fetch(url, options).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok) {
                    throw new Error(extractError(data, 'Request failed (' + response.status + ')'));
                }
                return data;
            });
        });
    }

    function toast(icon, title) {
        if (window.Swal && typeof Swal.fire === 'function') {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 2800, timerProgressBar: true });
        } else {
            alert(title);
        }
    }

    function showModal(selector) {
        if (window.jQuery && jQuery(selector).modal) {
            jQuery(selector).modal('show');
        }
    }

    function hideModal(selector) {
        if (window.jQuery && jQuery(selector).modal) {
            jQuery(selector).modal('hide');
        }
    }

    function setError(selector, message) {
        var $el = jQuery(selector);
        if (message) {
            $el.text(message).show();
        } else {
            $el.text('').hide();
        }
    }

    // ── Three-dot menu ───────────────────────────────────
    var $menu = jQuery('#pqaMenu');
    var activeKebab = null;

    jQuery(document).on('click', '.js-pqa-kebab', function (e) {
        e.preventDefault();
        e.stopPropagation();
        activeKebab = this;
        var $btn = jQuery(this);
        var isActive = String($btn.attr('data-active')) === '1';
        var $toggle = $menu.find('[data-action="toggle"]');
        $toggle.html('<i class="fas ' + (isActive ? 'fa-ban' : 'fa-check') + '"></i><span>' + (isActive ? 'Inactive (Deactivate)' : 'Active (Activate)') + '</span>');
        $toggle.toggleClass('danger', isActive).toggleClass('success', !isActive);

        var canEdit = String($btn.attr('data-can-edit') || '1') === '1';
        $menu.find('.pqa-menu-item').each(function () {
            var act = jQuery(this).attr('data-action');
            if (!canEdit && act !== 'history') {
                jQuery(this).hide();
            } else {
                jQuery(this).show();
            }
        });
        $menu.find('.pqa-menu-sep').toggle(canEdit);

        $menu.show();
        var rect = this.getBoundingClientRect();
        var menuW = $menu.outerWidth();
        var menuH = $menu.outerHeight();
        var left = rect.right - menuW;
        if (left < 8) left = 8;
        if (left + menuW > window.innerWidth - 8) left = window.innerWidth - menuW - 8;
        var top = rect.bottom + 6;
        if (top + menuH > window.innerHeight - 8) {
            top = Math.max(8, rect.top - menuH - 6);
        }
        $menu.css({ left: left + 'px', top: top + 'px' });
    });

    jQuery(document).on('click', function (e) {
        if (!jQuery(e.target).closest('#pqaMenu, .js-pqa-kebab').length) {
            $menu.hide();
        }
    });
    jQuery(window).on('scroll resize', function () { $menu.hide(); });

    $menu.on('click', '.pqa-menu-item', function () {
        var action = jQuery(this).attr('data-action');
        var btn = activeKebab;
        $menu.hide();
        if (!btn) return;

        var $btn = jQuery(btn);
        var id = $btn.attr('data-id');
        var name = $btn.attr('data-name') || '';
        var isActive = String($btn.attr('data-active')) === '1';

        if (action === 'toggle') {
            var actionText = isActive ? 'Deactivate' : 'Activate';
            Swal.fire({
                title: actionText + ' Product?',
                html: '<b>' + esc(name) + '</b><br><small class="text-muted">' + (isActive ? 'Product inactive ho jayega aur sale/purchase forms me hide rahega.' : 'Product active ho jayega aur sale/purchase forms me show hoga.') + '</small>',
                icon: isActive ? 'warning' : 'success',
                showCancelButton: true,
                confirmButtonText: 'Yes, ' + actionText,
                confirmButtonColor: isActive ? '#dc2626' : '#059669',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                requestJson(pqaUrl(ROUTES.toggleActive, id), { method: 'POST' })
                    .then(function (data) {
                        if (data.success === false) throw new Error(data.message || 'Status update failed.');
                        toast('success', data.message || 'Product status updated.');
                        setTimeout(function () { location.reload(); }, 500);
                    })
                    .catch(function (err) {
                        Swal.fire('Error', err.message, 'error');
                    });
            });
        } else if (action === 'offer') {
            openOfferModal(id);
        } else if (action === 'adjust') {
            openStockModal(id);
        } else if (action === 'waste') {
            openWasteModal(id);
        } else if (action === 'recipe') {
            openRecipeModal(id);
        } else if (action === 'history') {
            openHistoryModal(id);
        }
    });

    // ── Offer ────────────────────────────────────────────
    var offerBasePrice = 0;

    function recalcOffer() {
        var percent = parseFloat(jQuery('#pqaOfferPercent').val()) || 0;
        var amount = parseFloat(jQuery('#pqaOfferAmount').val()) || 0;
        var percDiscount = offerBasePrice * percent / 100;
        var total = Math.min(offerBasePrice, percDiscount + amount);
        jQuery('#pqaOfferTotal').text(fmtMoney(percDiscount + amount));
        jQuery('#pqaOfferFinal').text(fmtMoney(Math.max(0, offerBasePrice - total)));
    }

    function openOfferModal(id) {
        setError('#pqaOfferError', '');
        requestJson(pqaUrl(ROUTES.offerInfo, id))
            .then(function (data) {
                offerBasePrice = parseFloat(data.product.base_price) || 0;
                jQuery('#pqaOfferProductName').text(data.product.name);
                jQuery('#pqaOfferBasePrice').text(fmtMoney(offerBasePrice));
                jQuery('#pqaOfferPercent').val(data.offer ? data.offer.discount_percentage : 0);
                jQuery('#pqaOfferAmount').val(data.offer ? data.offer.discount_amount : 0);
                jQuery('#pqaOfferStatus').val(data.offer ? String(data.offer.status) : '1');
                jQuery('#pqaOfferDate').val(data.offer && data.offer.date ? String(data.offer.date).substring(0, 10) : new Date().toISOString().substring(0, 10));
                recalcOffer();
                showModal('#pqaOfferModal');
            })
            .catch(function (err) {
                Swal.fire('Error', err.message, 'error');
            });
    }

    jQuery(document).on('input', '#pqaOfferPercent, #pqaOfferAmount', recalcOffer);

    jQuery(document).on('click', '#pqaOfferSave', function () {
        var $btn = jQuery(this).prop('disabled', true).text('Saving...');
        var id = activeKebab ? jQuery(activeKebab).attr('data-id') : null;
        var payload = {
            discount_percentage: parseFloat(jQuery('#pqaOfferPercent').val()) || 0,
            discount_amount: parseFloat(jQuery('#pqaOfferAmount').val()) || 0,
            date: jQuery('#pqaOfferDate').val() || null,
            status: parseInt(jQuery('#pqaOfferStatus').val(), 10) || 0
        };
        setError('#pqaOfferError', '');
        requestJson(pqaUrl(ROUTES.offerStore, id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        }).then(function (data) {
            toast('success', data.message || 'Offer saved.');
            hideModal('#pqaOfferModal');
            setTimeout(function () { location.reload(); }, 550);
        }).catch(function (err) {
            setError('#pqaOfferError', err.message);
            $btn.prop('disabled', false).text('Save Offer');
        });
    });

    // ── Stock adjustment / Waste ─────────────────────────
    var stockModalData = null;
    var wasteModalData = null;

    function fillUnits($select, units, baseUnit) {
        $select.empty();
        if (!Array.isArray(units) || units.length === 0) {
            units = [{ label: baseUnit || 'pcs', factor: 1, is_base: true }];
        }
        units.forEach(function (u) {
            $select.append(jQuery('<option>').val(u.label).text(u.is_base ? u.label + ' (Base)' : u.label));
        });
    }

    function currentVariantStock(data, variantId) {
        if (!variantId) return parseFloat(data.product.stock) || 0;
        var found = (data.variants || []).find(function (v) { return String(v.id) === String(variantId); });
        return found ? (parseFloat(found.stock) || 0) : 0;
    }

    function openStockModal(id) {
        setError('#pqaStockError', '');
        requestJson(pqaUrl(ROUTES.stockInfo, id))
            .then(function (data) {
                stockModalData = data;
                jQuery('#pqaStockProductName').text(data.product.name);
                jQuery('#pqaStockBaseUnit').text(data.product.unit || 'unit');
                var $variantWrap = jQuery('#pqaStockVariantWrap');
                var $variant = jQuery('#pqaStockVariant').empty();
                $variantWrap.hide();
                $variant.append(jQuery('<option>').val('').text('Default'));
                if (data.variants && data.variants.length) {
                    $variant.empty();
                    data.variants.forEach(function (v) {
                        $variant.append(jQuery('<option>').val(v.id).text(v.name + ' (Stock: ' + fmtQty(v.stock) + ' ' + (data.product.unit || '') + ')'));
                    });
                    $variantWrap.show();
                }
                fillUnits(jQuery('#pqaStockUnit'), data.units, data.product.unit);
                var stock = currentVariantStock(data, $variant.val());
                jQuery('#pqaStockCurrent').text(fmtQty(stock));
                jQuery('#pqaStockQty').val(stock);
                jQuery('#pqaStockNote').val('');
                showModal('#pqaStockModal');
            })
            .catch(function (err) { Swal.fire('Error', err.message, 'error'); });
    }

    jQuery(document).on('change', '#pqaStockVariant', function () {
        if (!stockModalData) return;
        var stock = currentVariantStock(stockModalData, jQuery(this).val());
        jQuery('#pqaStockCurrent').text(fmtQty(stock));
    });

    jQuery(document).on('click', '#pqaStockSave', function () {
        var id = activeKebab ? jQuery(activeKebab).attr('data-id') : null;
        var qty = jQuery('#pqaStockQty').val();
        if (qty === '' || parseFloat(qty) < 0 || isNaN(parseFloat(qty))) {
            setError('#pqaStockError', 'Please enter a valid new quantity (0 or greater).');
            return;
        }
        var $btn = jQuery(this).prop('disabled', true).text('Saving...');
        setError('#pqaStockError', '');
        var variantId = jQuery('#pqaStockVariant').val();
        requestJson(pqaUrl(ROUTES.adjustStock, id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                variant_id: variantId ? parseInt(variantId, 10) : null,
                new_quantity: parseFloat(qty),
                unit: jQuery('#pqaStockUnit').val(),
                note: jQuery('#pqaStockNote').val()
            })
        }).then(function (data) {
            toast('success', data.message || 'Stock adjusted.');
            hideModal('#pqaStockModal');
            setTimeout(function () { location.reload(); }, 550);
        }).catch(function (err) {
            setError('#pqaStockError', err.message);
            $btn.prop('disabled', false).text('Save Adjustment');
        });
    });

    function openWasteModal(id) {
        setError('#pqaWasteError', '');
        requestJson(pqaUrl(ROUTES.stockInfo, id))
            .then(function (data) {
                wasteModalData = data;
                jQuery('#pqaWasteProductName').text(data.product.name);
                jQuery('#pqaWasteBaseUnit').text(data.product.unit || 'unit');
                var $variantWrap = jQuery('#pqaWasteVariantWrap');
                var $variant = jQuery('#pqaWasteVariant').empty();
                $variantWrap.hide();
                $variant.append(jQuery('<option>').val('').text('Default'));
                if (data.variants && data.variants.length) {
                    $variant.empty();
                    data.variants.forEach(function (v) {
                        $variant.append(jQuery('<option>').val(v.id).text(v.name + ' (Stock: ' + fmtQty(v.stock) + ' ' + (data.product.unit || '') + ')'));
                    });
                    $variantWrap.show();
                }
                fillUnits(jQuery('#pqaWasteUnit'), data.units, data.product.unit);
                jQuery('#pqaWasteCurrent').text(fmtQty(currentVariantStock(data, $variant.val())));
                jQuery('#pqaWasteQty').val('');
                jQuery('#pqaWasteNote').val('');
                showModal('#pqaWasteModal');
            })
            .catch(function (err) { Swal.fire('Error', err.message, 'error'); });
    }

    jQuery(document).on('change', '#pqaWasteVariant', function () {
        if (!wasteModalData) return;
        jQuery('#pqaWasteCurrent').text(fmtQty(currentVariantStock(wasteModalData, jQuery(this).val())));
    });

    jQuery(document).on('click', '#pqaWasteSave', function () {
        var id = activeKebab ? jQuery(activeKebab).attr('data-id') : null;
        var qty = jQuery('#pqaWasteQty').val();
        if (qty === '' || parseFloat(qty) <= 0 || isNaN(parseFloat(qty))) {
            setError('#pqaWasteError', 'Please enter a quantity greater than 0.');
            return;
        }
        var $btn = jQuery(this).prop('disabled', true).text('Saving...');
        setError('#pqaWasteError', '');
        var variantId = jQuery('#pqaWasteVariant').val();
        requestJson(pqaUrl(ROUTES.waste, id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                variant_id: variantId ? parseInt(variantId, 10) : null,
                quantity: parseFloat(qty),
                unit: jQuery('#pqaWasteUnit').val(),
                note: jQuery('#pqaWasteNote').val()
            })
        }).then(function (data) {
            toast('success', data.message || 'Waste entry saved.');
            hideModal('#pqaWasteModal');
            setTimeout(function () { location.reload(); }, 550);
        }).catch(function (err) {
            setError('#pqaWasteError', err.message);
            $btn.prop('disabled', false).text('Save Waste');
        });
    });

    // ── Recipe ───────────────────────────────────────────
    var recipeModalData = null;

    function findMaterial(id) {
        if (!recipeModalData) return null;
        return (recipeModalData.raw_materials || []).find(function (m) { return String(m.id) === String(id); }) || null;
    }

    function fillRecipeUnits($row, material, selectedUnit) {
        var $unit = $row.find('.pqa-recipe-unit').empty();
        var units = (material && Array.isArray(material.units) && material.units.length)
            ? material.units
            : [{ label: material ? material.base_unit : 'pcs', factor: 1, is_base: true }];
        units.forEach(function (u) {
            $unit.append(jQuery('<option>').val(u.label).text(u.is_base ? u.label + ' (Base)' : u.label));
        });
        if (selectedUnit) {
            var matched = false;
            units.forEach(function (u) {
                if (String(u.label).toLowerCase() === String(selectedUnit).toLowerCase()) matched = true;
            });
            if (matched) $unit.val(selectedUnit);
        }
    }

    function addRecipeRow(item) {
        item = item || {};
        var $row = jQuery('<div class="pqa-recipe-row"></div>');
        var $raw = jQuery('<select class="pqa-input pqa-recipe-raw"></select>');
        $raw.append(jQuery('<option value="">Select raw material</option>'));
        (recipeModalData.raw_materials || []).forEach(function (m) {
            $raw.append(jQuery('<option>').val(m.id).text(m.name + ' (' + m.base_unit + ') — Stock: ' + fmtQty(m.stock)));
        });
        var $qty = jQuery('<input type="number" step="any" min="0.0001" class="pqa-input pqa-recipe-qty" placeholder="Qty">');
        var $unit = jQuery('<select class="pqa-input pqa-recipe-unit"></select>');
        var $remove = jQuery('<button type="button" class="pqa-icon-btn pqa-recipe-remove" title="Remove"><i class="fas fa-times"></i></button>');

        $row.append($raw, $qty, $unit, $remove);

        if (item.raw_material_id) {
            $raw.val(String(item.raw_material_id));
            var material = findMaterial(item.raw_material_id);
            fillRecipeUnits($row, material, item.unit || (material ? material.base_unit : ''));
            $qty.val(item.quantity || '');
        } else {
            fillRecipeUnits($row, null, '');
        }

        $raw.on('change', function () {
            var material = findMaterial(jQuery(this).val());
            fillRecipeUnits($row, material, material ? material.base_unit : '');
        });

        $remove.on('click', function () {
            if (jQuery('#pqaRecipeRows .pqa-recipe-row').length > 1) {
                $row.remove();
            } else {
                $raw.val('');
                $qty.val('');
                fillRecipeUnits($row, null, '');
            }
        });

        jQuery('#pqaRecipeRows').append($row);
    }

    function openRecipeModal(id) {
        setError('#pqaRecipeError', '');
        requestJson(pqaUrl(ROUTES.recipeInfo, id))
            .then(function (data) {
                recipeModalData = data;
                jQuery('#pqaRecipeProductName').text(data.product.name);
                jQuery('#pqaRecipeNotes').val(data.recipe ? (data.recipe.notes || '') : '');
                jQuery('#pqaRecipeActive').prop('checked', data.recipe ? !!data.recipe.is_active : true);
                jQuery('#pqaRecipeId').val(data.recipe ? data.recipe.id : '');
                jQuery('#pqaRecipeRows').empty();
                if (data.recipe && data.recipe.items && data.recipe.items.length) {
                    data.recipe.items.forEach(function (item) { addRecipeRow(item); });
                } else {
                    addRecipeRow(null);
                }
                showModal('#pqaRecipeModal');
            })
            .catch(function (err) { Swal.fire('Error', err.message, 'error'); });
    }

    jQuery(document).on('click', '#pqaRecipeAddRow', function () {
        if (!recipeModalData) return;
        addRecipeRow(null);
    });

    jQuery(document).on('click', '#pqaRecipeSave', function () {
        if (!recipeModalData) return;
        var id = recipeModalData.product.id;
        var items = [];
        jQuery('#pqaRecipeRows .pqa-recipe-row').each(function () {
            var raw = jQuery(this).find('.pqa-recipe-raw').val();
            var qty = parseFloat(jQuery(this).find('.pqa-recipe-qty').val());
            var unit = jQuery(this).find('.pqa-recipe-unit').val();
            if (raw && qty > 0) {
                items.push({ raw_material_id: raw, quantity: qty, unit: unit || '' });
            }
        });
        if (!items.length) {
            setError('#pqaRecipeError', 'Kam az kam ek raw material aur quantity add karein.');
            return;
        }

        var recipeId = jQuery('#pqaRecipeId').val();
        var url = recipeId ? pqaUrl(ROUTES.recipeUpdate, recipeId) : ROUTES.recipeStore;
        var formData = new FormData();
        formData.append('_token', CSRF);
        formData.append('product_id', id);
        formData.append('notes', jQuery('#pqaRecipeNotes').val() || '');
        formData.append('is_active', jQuery('#pqaRecipeActive').is(':checked') ? '1' : '0');
        if (recipeId) formData.append('_method', 'PUT');
        items.forEach(function (item, index) {
            formData.append('items[' + index + '][raw_material_id]', item.raw_material_id);
            formData.append('items[' + index + '][quantity]', item.quantity);
            formData.append('items[' + index + '][unit]', item.unit);
            formData.append('items[' + index + '][order_types]', 'all');
        });

        var $btn = jQuery(this).prop('disabled', true).text('Saving...');
        setError('#pqaRecipeError', '');
        requestJson(url, { method: 'POST', body: formData })
            .then(function (data) {
                toast('success', data.message || 'Recipe saved.');
                hideModal('#pqaRecipeModal');
                setTimeout(function () { location.reload(); }, 550);
            })
            .catch(function (err) {
                setError('#pqaRecipeError', err.message);
                $btn.prop('disabled', false).text('Save Recipe');
            });
    });

    // ── History ──────────────────────────────────────────
    function formatDate(value) {
        if (!value) return '-';
        var d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString(undefined, { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function openHistoryModal(id) {
        jQuery('#pqaHistoryBody').html('<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2 d-block"></i> Loading history...</div>');
        showModal('#pqaHistoryModal');
        requestJson(pqaUrl(ROUTES.history, id))
            .then(function (data) {
                var unit = data.product.unit || 'pcs';
                jQuery('#pqaHistoryProductName').text(data.product.name);
                var summary = data.summary || { entries: 0, total_qty: 0, total_amount: 0 };
                var html = '';
                html += '<div class="pqa-summary-grid">';
                html += '<div class="pqa-summary-card"><div class="pqa-summary-val">' + esc(summary.entries) + '</div><div class="pqa-summary-lbl">Sale Entries</div></div>';
                html += '<div class="pqa-summary-card"><div class="pqa-summary-val">' + esc(fmtQty(summary.total_qty)) + ' ' + esc(unit) + '</div><div class="pqa-summary-lbl">Total Qty Sold</div></div>';
                html += '<div class="pqa-summary-card"><div class="pqa-summary-val">Rs. ' + esc(fmtMoney(summary.total_amount)) + '</div><div class="pqa-summary-lbl">Total Sale Amount</div></div>';
                html += '</div>';

                if (!data.items || data.items.length === 0) {
                    html += '<div class="text-center py-5 text-muted"><i class="fas fa-receipt fa-2x mb-2 d-block" style="opacity:.3;"></i>Is product ki abhi tak koi sale nahi hui.</div>';
                } else {
                    html += '<div class="table-responsive"><table class="table table-hover table-sm pqa-history-table mb-0">';
                    html += '<thead><tr><th>Date</th><th>Invoice</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th><th>Customer</th><th>Type</th></tr></thead><tbody>';
                    data.items.forEach(function (row) {
                        var typeLabel = String(row.order_type || 'takeaway').replace(/_/g, ' ');
                        typeLabel = typeLabel.charAt(0).toUpperCase() + typeLabel.slice(1);
                        html += '<tr>';
                        html += '<td class="text-nowrap">' + esc(formatDate(row.date)) + '</td>';
                        html += '<td class="fw-semibold">' + esc(row.invoice_no) + (row.variant ? ' <span class="badge bg-light text-primary border">' + esc(row.variant) + '</span>' : '') + '</td>';
                        html += '<td class="text-end fw-bold">' + esc(fmtQty(row.qty)) + ' ' + esc(unit) + '</td>';
                        html += '<td class="text-end">Rs. ' + esc(fmtMoney(row.price)) + '</td>';
                        html += '<td class="text-end fw-bold text-success">Rs. ' + esc(fmtMoney(row.total)) + '</td>';
                        html += '<td>' + esc(row.customer || 'Walk-in') + '</td>';
                        html += '<td><span class="badge bg-light text-dark border">' + esc(typeLabel) + '</span></td>';
                        html += '</tr>';
                    });
                    html += '</tbody></table></div>';
                }
                jQuery('#pqaHistoryBody').html(html);
            })
            .catch(function (err) {
                jQuery('#pqaHistoryBody').html('<div class="alert alert-danger mb-0">' + esc(err.message) + '</div>');
            });
    }
})();
</script>
