{{-- Scoped styles from resources/views/vendor/voyager/us_customer_order_leatest/query/plan.blade.php (only #invoice) --}}
<style>
#invoice {
    font-family: Arial, sans-serif;
    color: #333;
}

#invoice h1,
#invoice h2,
#invoice h3 {
    color: #333;
}

#invoice h1 {
    display: flex;
    justify-content: center;
}

#invoice table {
    width: 100%;
    border-collapse: collapse;
}

#invoice th,
#invoice td {
    padding: 2px;
    text-align: left;
    font-size: 12px;
    font-weight: 400;
}

#invoice th {
    padding-left: 10px;
}

#invoice .summary {
    font-weight: bold;
}

#invoice .main-tables {
    display: grid;
    flex-wrap: wrap;
    grid-template-columns: 1fr 1fr;
    grid-gap: 8px;
}

#invoice .main-table1 {
    border: 1px solid black;
    height: fit-content;
}

#invoice .main-table1 h4 {
    margin: 0px;
    padding: 5px 0px 5px 10px;
    border-bottom: 1px solid black;
}

#invoice .main-table1 th {
    border-right: 1px solid black;
}

#invoice .form2 table th td {
    font-weight: 600px !important;
    text-align: center;
    display: flex !important;
    justify-content: center;
    padding-left: 10px;
}

#invoice .form2 th {
    border-bottom: 1px solid black;
    border-right: 1px solid black;
}

#invoice .form2 td {
    border-right: 1px solid black;
}

#invoice .form2 table tr {
    font-weight: 600px !important;
    text-align: center;
}

#invoice .form2 table th {
    font-weight: 600px !important;
    text-align: center;
}

#invoice .form2 table td {
    font-weight: 600px !important;
    text-align: center;
}

#invoice .heading-last {
    border: 1px solid black;
    background-color: #f2f2f2;
}

@media print {
    #invoice {
        margin: 0;
        font-size: 8px;
    }

    #invoice tr {
        padding: 0px !important;
        margin: 0px !important;
    }

    #invoice th {
        padding: 0px !important;
        margin: 0px !important;
    }

    #invoice td {
        padding: 0px !important;
        margin: 0px !important;
    }

    #invoice .main-table1 {
        page-break-inside: avoid;
    }

    #invoice .table2 {
        page-break-inside: avoid;
    }

    #invoice .form2 {
        width: 100%;
        margin: 0;
    }

    #invoice table,
    #invoice th,
    #invoice td {
        border: 1px solid #000;
    }

    #invoice th,
    #invoice td {
        padding: 5px;
    }

    #invoice img {
        width: 100%;
        height: auto;
    }
}

#invoice .top-line p {
    margin: 0 !important;
}

#invoice .main-table2 {
    border: 1px solid black;
    border-top: none;
}

#invoice .main-table2 h4 {
    margin: 0px;
    padding: 5px 10px;
    border-bottom: 1px solid black;
}

#invoice .main-table2 th {
    border-right: 1px solid black;
}

#invoice .table2 {
    margin-top: 30px;
}

#invoice .page-break {
    page-break-after: always;
}

#invoice th, #invoice td {
    border: 1px solid #ddd;
    padding: 8px;
}

#invoice tr:nth-child(even) {
    background-color: #f2f2f2;
}

#invoice tr:nth-child(odd) {
    background-color: #ffffff;
}

#invoice tr:hover {
    background-color: #ddd;
}

/* Sheet / Cost boxes: match plan.blade.php black cell borders (overrides #ddd above). */
#invoice .main-table1 th,
#invoice .main-table1 td {
    border: 1px solid #000;
}

#invoice .number-format {
    text-align: right;
}

#invoice .cmx-controls {
    border: 1px solid #ddd;
    padding: 10px;
    margin-bottom: 16px;
    background: #fafafa;
}

#invoice .cmx-note {
    font-size: 11px;
    color: #555;
    margin-top: 8px;
}

#invoice .cmx-ref-grid th,
#invoice .cmx-ref-grid td {
    font-weight: 400;
    text-align: center;
}

#invoice .cmx-pdf-page-footer {
    text-align: center;
    margin-top: 14px;
    padding-top: 8px;
    font-size: 11px;
    font-weight: 600;
    border-top: 1px solid #ccc;
}

#invoice .cmx-ups-print-url {
    display: none;
    font-size: 10px;
    word-break: break-all;
}

@media print {
    #invoice .cmx-ups-print-url {
        display: inline !important;
    }
}
</style>
