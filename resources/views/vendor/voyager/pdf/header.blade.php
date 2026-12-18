{{--<tr>--}}


{{--    <th>--}}
{{--        ID--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Invoice ID--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Customer Name--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Sale Representative--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Job Name--}}
{{--    </th>--}}

{{--    <th>--}}
{{--        Designer Name--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Design Type--}}
{{--    </th>--}}
{{--    --}}{{--                                                <th>--}}
{{--    --}}{{--                                                    Time Count--}}
{{--    --}}{{--                                                </th>--}}
{{--    <th>--}}
{{--        URL--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Created_at--}}
{{--    </th>--}}
{{--    <th>--}}
{{--        Status--}}
{{--    </th>--}}
{{--    @if(Auth::user()->hasRole('admin'))--}}
{{--        <th>--}}
{{--            Approve Time--}}
{{--        </th>--}}
{{--        <th>--}}
{{--            Designer Progress--}}
{{--        </th>--}}
{{--    @endif--}}

{{--    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
{{--</tr>--}}


{{--<tr style="background-color: #f2f2f2;">--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">ID</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Invoice ID</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Customer Name</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Sale Representative</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Job Name</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Designer Name</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Design Type</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">URL</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Created_at</th>--}}
{{--    <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Status</th>--}}
{{--    @if(Auth::user()->hasRole('admin'))--}}
{{--        <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Approve Time</th>--}}
{{--        <th style="border: 1px solid #ccc; padding: 8px; font-weight: bold; text-align: left; background-color: #e0e0e0;">Designer Progress</th>--}}
{{--    @endif--}}
{{--    <th class="actions text-right" style="border: 1px solid #ccc; padding: 8px; color: #fff; background-color: #e0e0e0; font-weight: bold;">{{ __('voyager::generic.actions') }}</th>--}}
{{--</tr>--}}

<tr style="background-color: #f2f2f2;">
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Representative
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        ID
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Invoice ID
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Order No
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Customer Name
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Job Name
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Designer Name
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Design Type
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Preview
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Country
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Created At
    </th>

    @if($tab == "approve")
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Approved At
        </th>
    @endif
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: center; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Spell Check
    </th>
    <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
        Status
    </th>
    @if(checkUserRoles("admin") || (checkUserRoles("Designer") && $tab == "progress"))
        <th style="border: 1px solid #ccc; padding: 12px; font-weight:bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Designer Progress
        </th>
    @endif
    <th class="actions text-right"
        style="border: 1px solid #ccc; padding: 12px; color: #fff; background-color: #333; font-weight: bold; ">{{ __('voyager::generic.actions') }} </th>
</tr>
