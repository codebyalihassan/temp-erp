{{-- Corrugated material confirmation for RFQ create / query edit --}}
@php
    $corrugatedMaterialIds = \Illuminate\Support\Facades\DB::table('us_order_materials')
        ->where('carrugated', 1)
        ->pluck('id')
        ->map(static fn ($id) => (int) $id)
        ->values()
        ->all();
@endphp
<script>
    (function ($) {
        const CORRUGATED_MATERIAL_IDS = @json($corrugatedMaterialIds);
        const CORRUGATED_MESSAGE =
            'For the time being, we will not be working on corrugated packaging products.\n\n' +
            'The sales team must obtain confirmation before preparing any quotations involving corrugated materials.';

        const corrugatedIdSet = {};
        CORRUGATED_MATERIAL_IDS.forEach(function (id) {
            corrugatedIdSet[String(id)] = true;
        });

        function parseMaterialId(value) {
            const id = parseInt(value, 10);
            return Number.isFinite(id) && id > 0 ? id : null;
        }

        function isCorrugatedMaterialId(id) {
            if (!id) {
                return false;
            }
            return !!corrugatedIdSet[String(id)];
        }

        function optionMarkedCorrugated($option) {
            if (!$option || !$option.length) {
                return false;
            }
            const flag = String($option.attr('data-carrugated') || '').trim();
            return flag === '1' || flag.toLowerCase() === 'true';
        }

        function isCorrugatedSelection($el) {
            const id = parseMaterialId($el.val());
            if (!id) {
                return false;
            }
            if ($el.is('select')) {
                const $opt = $el.find('option:selected');
                if (optionMarkedCorrugated($opt) || isCorrugatedMaterialId(id)) {
                    return true;
                }
            }
            return isCorrugatedMaterialId(id);
        }

        function collectSelectedMaterialIds($form) {
            const ids = {};
            $form.find('select.board_id, select.materialDropdown, input[name="board_id[]"], input[name^="board_id["]').each(function () {
                const id = parseMaterialId($(this).val());
                if (id) {
                    ids[String(id)] = true;
                }
            });
            return Object.keys(ids).map(function (id) {
                return parseInt(id, 10);
            });
        }

        function formHasCorrugatedMaterial($form) {
            const selected = collectSelectedMaterialIds($form);
            for (let i = 0; i < selected.length; i++) {
                if (isCorrugatedMaterialId(selected[i])) {
                    return true;
                }
            }
            // Also honor data-carrugated on currently selected options (covers stale ID cache).
            let found = false;
            $form.find('select.board_id, select.materialDropdown').each(function () {
                if (isCorrugatedSelection($(this))) {
                    found = true;
                    return false;
                }
            });
            return found;
        }

        function showCorrugatedAlert() {
            if (typeof toastr !== 'undefined') {
                toastr.warning(CORRUGATED_MESSAGE.replace(/\n\n/g, ' '));
            }
            window.alert(CORRUGATED_MESSAGE);
        }

        /**
         * Returns true when save may continue.
         * If any selected material is corrugated, user must confirm.
         */
        window.confirmCorrugatedMaterialSelection = function (formEl) {
            const $form = formEl ? $(formEl) : $('#myForm, #edit_form').first();
            if (!$form.length || !formHasCorrugatedMaterial($form)) {
                return true;
            }
            return window.confirm(
                CORRUGATED_MESSAGE +
                '\n\nHave you obtained confirmation to proceed with this corrugated quotation?'
            );
        };

        // Alert as soon as a corrugated material is chosen.
        $(document).on('change', '#myForm select.board_id, #myForm select.materialDropdown, #edit_form select.board_id, #edit_form select.materialDropdown', function () {
            if (isCorrugatedSelection($(this))) {
                showCorrugatedAlert();
            }
        });
    })(jQuery);
</script>
