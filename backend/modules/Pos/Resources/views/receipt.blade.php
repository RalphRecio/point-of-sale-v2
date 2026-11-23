<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt</title>
    <style>
        body {
            font-family: "Courier New", Courier, monospace;
            margin: 20px;
            font-size: 18px; /* Increased base font size */
        }
        h1 {
            text-align: center;
            font-size: 26px; /* Larger font size for the title */
        }
        .center-text {
            display: block;
            text-align: center;
            margin-top: 5px;
            font-size: 20px; /* Larger font size for center text */
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            table-layout: auto;
        }
        th, td {
            border: 1px solid #000;
            padding: 10px; /* Increased padding for better readability */
            text-align: left;
            word-wrap: break-word;
            font-size: 16px; /* Larger font size for table content */
        }
        th {
            background-color: #f2f2f2;
            font-size: 20px; /* Larger font size for table headers */
        }
        @media print {
            body {
                margin: 10px;
            }
            table {
                width: auto;
                max-width: 100%;
            }
        }

        .item-row {
            display: flex;
            justify-content: space-between; /* Ensures spacing between items */
            align-items: center; /* Aligns items vertically */
            width: 100%; /* Ensures full width usage */
            font-size: 18px; /* Larger font size for item rows */
        }

        .item-name {
            flex: 2; /* Takes more space for longer product names */
            text-align: left;
        }

        .item-qty {
            flex: 1; /* Takes less space */
            text-align: center;
        }

        .item-total {
            flex: 1; /* Takes less space */
            text-align: right;
        }

        .text-xl {
            font-size: 18px; /* Larger font size for subtotal, cash, and change */
        }
    </style>
    <script>
        window.onload = function() {
            window.print();
            window.onafterprint = function() {
                window.close();
            };
        };
    </script>
</head>
<body>
    <h1>Baby Angelic Pharmacy</h1>
    <span class="center-text">167 Country Drive Street, Country Homes Subdv., 4024</span>
    <p><strong>Invoice Number:</strong> {{ $sale->invoice_number }}</p>
    <p><strong>Customer:</strong> {{ $sale->customer }}</p>
    <p><strong>Sale Date:</strong> {{ $sale->sale_date }}</p>
    <p><strong>=========================================================================================================================</strong></p>

    @foreach ($sale->saleItems as $item)
   
    <div class="item-row">
        <span class="item-name">{{ $item->product->name }}</span>
        <span class="item-qty center-text">{{ $item->quantity }} x {{ $item->price }}</span>
        <span class="item-total">{{ number_format($item->subtotal, 2) }}</span>
    </div>
   
    @endforeach

    <p><strong>=========================================================================================================================</strong></p>

    <div class="item-row text-xl">
        <span class="item-name"><strong>Sub Total</strong></span>
        <span class="item-total"><strong>{{ number_format($sale->total_amount, 2) }}</strong></span>
    </div> 

    <div class="item-row text-xl">
        <span class="item-name">Cash</span>
        <span class="item-total">{{ number_format($sale->payments->amount, 2) }}</span>
    </div> 

    <div class="item-row text-xl">
        <span class="item-name">Change</span>
        <span class="item-total">{{ number_format($sale->payments->amount - $sale->total_amount, 2) }}</span>
    </div> 

</body>
</html>
