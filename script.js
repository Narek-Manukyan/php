'use strict';

// ── CONSTANTS ──────────────────────────────────────────────────────────────
const PRICES = { benz: 500200, gas: 200100, diesel: 320700 };

const BRANDS_BY_FUEL = {
    benz:   ['rosneft', 'tatneft', 'lukoil'],
    gas:    ['shell', 'gazprom', 'bashneft'],
    diesel: ['tatneft', 'lukoil'],
};

const TARIFF_DISCOUNT   = { 'Эконом': 0.03, 'Избранный': 0.05, 'Премиум': 0.07 };
const PROMO_MAP         = { 'Эконом': [2, 5], 'Избранный': [5, 20], 'Премиум': [20, 50] };
const FUEL_LABELS       = { benz: 'Бензин', gas: 'Газ', diesel: 'Дизельное топливо' };
const REGION_LABELS     = { '1200': 'Ленинградская область', '800': 'Московская область', '500': 'Краснодарский край' };

// ── STATE ──────────────────────────────────────────────────────────────────
let state = {
    fuel:   'benz',
    promo:  5,
    tariff: 'Избранный',
};

// ── DOM REFS ───────────────────────────────────────────────────────────────
const $region     = $('#region');
const $tons       = $('#tons');
const $tonsValue  = $('#tonsValue');
const $maxHint    = $('#maxHint');
const $midTick    = $('#midTick');
const $maxTick    = $('#maxTick');
const $yearSave   = $('#yearSave');
const $monthSave  = $('#monthSave');
const $tariffBadge   = $('#tariffBadge');
const $tariffName    = $('#tariffName');
const $orderTariff   = $('#orderTariffName');
const $modalTariff   = $('#modalTariffName');
const $calcLoading   = $('#calcLoading');
const $modal      = $('#modal');

// ── RANGE FILL ─────────────────────────────────────────────────────────────
function updateRangeFill() {
    const min = +$tons.attr('min');
    const max = +$tons.attr('max');
    const val = +$tons.val();
    const pct = ((val - min) / (max - min)) * 100;
    $tons[0].style.setProperty('--pct', pct + '%');

    const mid = Math.round((min + max) / 2);
    $midTick.text(mid);
    $maxTick.text(max);
    $maxHint.text('макс. ' + max);
}

// ── SERVICES COUNTER ───────────────────────────────────────────────────────
function updateServicesCount() {
    const count = $('.service-item.active').length;
    $('#servicesCount').text('(' + count + '/4)');
}

// ── TARIFF DETECTION ───────────────────────────────────────────────────────
function detectTariff() {
    const t = +$tons.val();
    const f = state.fuel;

    if (f === 'benz') {
        state.tariff = t <= 100 ? 'Эконом' : t <= 300 ? 'Избранный' : 'Премиум';
    } else if (f === 'gas') {
        state.tariff = t <= 200 ? 'Эконом' : t <= 700 ? 'Избранный' : 'Премиум';
    } else {
        state.tariff = t <= 150 ? 'Эконом' : t <= 350 ? 'Избранный' : 'Премиум';
    }

    $tariffName.text(state.tariff);
    $orderTariff.text(state.tariff);
    $modalTariff.text(state.tariff);
}

// ── PROMO VISIBILITY ───────────────────────────────────────────────────────
function updatePromoVisibility() {
    const allowed = PROMO_MAP[state.tariff];
    if (!allowed.includes(state.promo)) {
        state.promo = allowed[allowed.length - 1];
    }

    $('.promo-btn').each(function () {
        const val = +$(this).data('promo');
        const ok  = allowed.includes(val);
        $(this).prop('disabled', !ok)
               .toggleClass('active', ok && val === state.promo);
    });
}

// ── FILTER BRANDS ─────────────────────────────────────────────────────────
function filterBrands() {
    const allowed = BRANDS_BY_FUEL[state.fuel];
    let hasActive = false;

    $('.brand-item').each(function () {
        const brand = $(this).data('brand');
        const show  = allowed.includes(brand);
        $(this).toggleClass('hidden', !show);
        if (!show) $(this).removeClass('active');
        if (show && $(this).hasClass('active')) hasActive = true;
    });

    // Ensure at least one brand is active
    if (!hasActive) {
        $('.brand-item:not(.hidden)').first().addClass('active');
    }
}

// ── FORMAT RUB ─────────────────────────────────────────────────────────────
function fmtRub(n) {
    if (n >= 1_000_000) {
        const m = n / 1_000_000;
        return 'от ' + (m % 1 === 0 ? m.toFixed(0) : m.toFixed(1)) + ' млн ₽';
    }
    return 'от ' + Math.round(n).toLocaleString('ru-RU') + ' ₽';
}

// ── AJAX CALCULATE ─────────────────────────────────────────────────────────
let calcTimer = null;

function calculate() {
    clearTimeout(calcTimer);
    $calcLoading.addClass('show');

    calcTimer = setTimeout(function () {
        const data = {
            fuel:   state.fuel,
            tons:   $tons.val(),
            region: $region.val(),
            promo:  state.promo,
            tariff: state.tariff,
        };

        $.ajax({
            url:    'calc.php',
            method: 'POST',
            data:   data,
            dataType: 'json',
            success: function (res) {
                $calcLoading.removeClass('show');
                if (res.success) {
                    $yearSave.text(res.year_save);
                    $monthSave.text(res.month_save);
                }
            },
            error: function () {
                // Fallback: calculate client-side
                $calcLoading.removeClass('show');
                const base      = PRICES[state.fuel] * +$tons.val();
                const tDisc     = base * TARIFF_DISCOUNT[state.tariff];
                const pDisc     = base * (state.promo / 100);
                const save      = Math.round(tDisc + pDisc);
                $yearSave.text(fmtRub(save * 12));
                $monthSave.text(fmtRub(save));
            }
        });
    }, 300);
}

// ── EVENTS ─────────────────────────────────────────────────────────────────

// Region change
$region.on('change', function () {
    const maxVal = +$(this).val();
    $tons.attr('max', maxVal);
    if (+$tons.val() > maxVal) {
        $tons.val(maxVal);
        $tonsValue.text(maxVal + ' тонн');
    }
    updateRangeFill();
    detectTariff();
    updatePromoVisibility();
    calculate();
});

// Range
$tons.on('input', function () {
    $tonsValue.text($(this).val() + ' тонн');
    updateRangeFill();
    detectTariff();
    updatePromoVisibility();
    calculate();
});

// Fuel tabs
$(document).on('click', '.fuel-tab', function () {
    $('.fuel-tab').removeClass('active');
    $(this).addClass('active');
    state.fuel = $(this).data('fuel');
    filterBrands();
    detectTariff();
    updatePromoVisibility();
    calculate();
});

// Brand select
$(document).on('click', '.brand-item', function () {
    if ($(this).hasClass('hidden')) return;
    $('.brand-item').removeClass('active');
    $(this).addClass('active');
});

// Service toggle (max 4)
$(document).on('click', '.service-item', function () {
    if ($(this).hasClass('active')) {
        $(this).removeClass('active');
    } else {
        if ($('.service-item.active').length < 4) {
            $(this).addClass('active');
        }
    }
    updateServicesCount();
});

// Promo select
$(document).on('click', '.promo-btn:not(:disabled)', function () {
    state.promo = +$(this).data('promo');
    $('.promo-btn').removeClass('active');
    $(this).addClass('active');
    calculate();
});

// ── MODAL OPEN ─────────────────────────────────────────────────────────────
$('#openModal').on('click', function () {
    // Fill summary
    $('#sumRegion').text(REGION_LABELS[$region.val()] || $region.val());
    $('#sumFuel').text(FUEL_LABELS[state.fuel]);
    $('#sumTons').text($tons.val() + ' тонн');
    $('#sumTariff').text(state.tariff);
    $('#sumSave').text($yearSave.text());
    $('#modalSummary').addClass('show');

    $modal.addClass('open');
    $('body').css('overflow', 'hidden');
});

function closeModal() {
    $modal.removeClass('open');
    $('body').css('overflow', '');
    $('#formMessage').text('').removeClass('success error');
}

$('#closeModal').on('click', closeModal);
$modal.on('click', function (e) {
    if ($(e.target).is($modal)) closeModal();
});
$(document).on('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
});

// ── FORM SUBMIT ─────────────────────────────────────────────────────────────
$('#sendForm').on('click', function () {
    const inn   = $('#inn').val().trim();
    const phone = $('#phone').val().replace(/\D/g, '');
    const email = $('#email').val().trim();
    const agree = $('#agree').is(':checked');

    // Clear previous errors
    $('.form-field input').removeClass('error-field');
    const $msg = $('#formMessage');
    $msg.text('').removeClass('success error');

    // Validation
    if (!/^\d{12}$/.test(inn)) {
        $('#inn').addClass('error-field');
        return showMsg('Ошибка: ИНН должен содержать ровно 12 цифр', 'error');
    }
    if (!/^\d{11}$/.test(phone)) {
        $('#phone').addClass('error-field');
        return showMsg('Ошибка: Телефон должен содержать ровно 11 цифр', 'error');
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        $('#email').addClass('error-field');
        return showMsg('Ошибка: Неверный формат e-mail', 'error');
    }
    if (!agree) {
        return showMsg('Ошибка: Подтвердите согласие с обработкой данных', 'error');
    }

    // Disable button & show spinner
    const $btn = $(this);
    $btn.prop('disabled', true);
    $('#sendBtnText').text('Отправляем...');
    $('#btnSpinner').show();

    $.ajax({
        url:    'send.php',
        method: 'POST',
        dataType: 'json',
        data: {
            inn:    inn,
            phone:  phone,
            email:  email,
            fuel:   state.fuel,
            tons:   $('#tons').val(),
            region: $region.val(),
            tariff: state.tariff,
            promo:  state.promo,
            year_save:  $yearSave.text(),
            month_save: $monthSave.text(),
        },
        success: function (res) {
            $btn.prop('disabled', false);
            $('#sendBtnText').text('Заказать тариф');
            $('#btnSpinner').hide();

            if (res.success) {
                showMsg('Спасибо! Успешно отправлено', 'success');
                // Clear form
                $('#inn').val('');
                $('#phone').val('');
                $('#email').val('');
                $('#agree').prop('checked', true);
                setTimeout(closeModal, 2200);
            } else {
                showMsg('Ошибка: ' + (res.message || 'Неизвестная ошибка'), 'error');
            }
        },
        error: function (xhr) {
            $btn.prop('disabled', false);
            $('#sendBtnText').text('Заказать тариф');
            $('#btnSpinner').hide();
            let msg = 'Ошибка соединения с сервером';
            try {
                const r = JSON.parse(xhr.responseText);
                if (r.message) msg = 'Ошибка: ' + r.message;
            } catch (e) {}
            showMsg(msg, 'error');
        }
    });
});

function showMsg(text, type) {
    const $msg = $('#formMessage');
    $msg.text(text).removeClass('success error').addClass(type);
}

// ── INIT ───────────────────────────────────────────────────────────────────
$(function () {
    filterBrands();
    updateRangeFill();
    updateServicesCount();
    detectTariff();
    updatePromoVisibility();
    calculate();
});