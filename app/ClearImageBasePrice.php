<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class ClearImageBasePrice extends Model
{

    public static function getValueById($id)
    {
        // Assuming you have a database table associated with this model
        // You can use Eloquent's find method to retrieve a record by its ID
        $record = self::find($id);

        // Check if the record exists
        if ($record) {
            // Access the value by its attribute, assuming 'value' is the column name
            return $record;
        } else {
            // Handle the case where the record with the provided ID does not exist
            return null;
        }
    }

}
