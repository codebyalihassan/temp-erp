<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Materials</title>
    <style>
        @media print {
            table {
                border-collapse: collapse;
                width: 100%;
            }
            table td {
                border: 1px solid black;
                padding: 6px;
            }
        }

    </style>
</head>
<body>
<h3>Materials</h3>
<table style="width: 100%; border-collapse: collapse; border-spacing: 0; margin-bottom: 0;">
    <tbody>
    @foreach($materials as $key => $material)
        <tr>
            <td style="border: 1px solid #000; padding: 6px;">{{ $material }}</td>
{{--            <td style="border: 1px solid #000; padding: 6px;">{{ @$colorWingMaterials[$key] }}</td>--}}
        </tr>
    @endforeach
    </tbody>
</table>

</body>
</html>
