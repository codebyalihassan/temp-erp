<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>100 Color Circles</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        body {
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            font-family: Arial, sans-serif;
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        .container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            justify-items: center;
        }

        .circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: bold;
            font-size: 14px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, .4);
        }
    </style>
</head>

<body>

    <h1>100 Color Circles (Responsive)</h1>

    <div class="container" id="colorContainer"></div>

    <script>

        const orderedColors = [

            "#674846",
            "#65000B",
            "#3D0C02",
            "#f82112",
            "#D05340",
            "#a44141",
            "#FF91A4",
            "#eaa4a4",
            "#BC8F8F",
            "#C08081",
            "#C54B8C",
            "#D8BFD8",
            "#FF9966",
            "#ED9121",
            "#B8860B",
            "#eab21a",
            "#FFD433",
            "#BA160C",
            "#FFFF00",
            "#DFFF00",
            "#e5df38",
            "#4CBB17",
            "#8DB600",
            "#7BA05B",
            "#50ce74",
            "#33FF57",
            "#3d8a5a",
            "#627a64",
            "#4A5D23",
            "#29AB87",
            "#33FFB3",
            "#7ac7b7",
            "#05d6d2",
            "#33FFF6",
            "#a4cbf4",
            "#7ec4e2",
            "#6495ED",
            "#33A1FF",
            "#3370ff",
            "#526de5",
            "#0032c7",
            "#0000FF",
            "#0095B6",
            "#4B0082",
            "#6F00FF",
            "#8C33FF",
            "#9966CC",
            "#B284BE",
            "#CCCCFF",
            "#856088",
            "#D433FF",
            "#c124d6",
            "#FF00FF",
            "#3B3C36",
            "#4A412A",
            "#393347",
            "#375081",
            "#4e7288",
            "#004953",
            "#006D6F"
        ];

        colors.forEach(color => {
            //check if not in array orderedColors
            if (!orderedColors.includes(color)) {
                console.log("color not in orderedColors", color);
            }
        });

        console.log("orderedColors.length", orderedColors.length);

        const container = document.getElementById('colorContainer');

        orderedColors.slice(0, 100).forEach(color => {
            const div = document.createElement('div');
            div.className = 'circle';
            div.style.background = color;
            div.innerText = color;
            container.appendChild(div);
        });
    </script>

</body>

</html>
