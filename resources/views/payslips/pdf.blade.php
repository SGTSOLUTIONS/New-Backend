@php
    // Helper function to convert numbers to Indian currency words
    function numberToWords($number) {
        $no = floor($number);
        $point = round($number - $no, 2) * 100;
        $hundred = null;
        $digits_1 = strlen($no);
        $i = 0;
        $str = array();
        $words = array('0' => '', '1' => 'One', '2' => 'Two',
            '3' => 'Three', '4' => 'Four', '5' => 'Five', '6' => 'Six',
            '7' => 'Seven', '8' => 'Eight', '9' => 'Nine',
            '10' => 'Ten', '11' => 'Eleven', '12' => 'Twelve',
            '13' => 'Thirteen', '14' => 'Fourteen',
            '15' => 'Fifteen', '16' => 'Sixteen', '17' => 'Seventeen',
            '18' => 'Eighteen', '19' =>'Nineteen', '20' => 'Twenty',
            '30' => 'Thirty', '40' => 'Forty', '50' => 'Fifty',
            '60' => 'Sixty', '70' => 'Seventy', '80' => 'Eighty',
            '90' => 'Ninety');
        $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');
        while ($i < $digits_1) {
            $divider = ($i == 2) ? 10 : 100;
            $number = floor($no % $divider);
            $no = floor($no / $divider);
            $i += ($divider == 10) ? 1 : 2;
            if ($number) {
                $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
                $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
                $str [] = ($number < 21) ? $words[$number].' '.$digits[$counter].$plural.' '.$hundred : $words[floor($number / 10) * 10].' '.$words[$number % 10].' '.$digits[$counter].$plural.' '.$hundred;
            } else $str[] = null;
        }
        $str = array_reverse($str);
        $result = implode('', $str);
        $points = ($point) ? ".".$words[$point / 10].' '.$words[$point = $point % 10] : '';

        if (empty(trim($result))) {
            $result = "Zero";
        }

        return $result . " Rupees Only";
    }
@endphp

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ date('F', mktime(0, 0, 0, $payslip->month, 10)) }} {{ $payslip->year }}</title>
    <style>
        /* CHANGED FONT TO DEJAVU SANS TO FIX RUPEE SYMBOL */
        body { font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 13px; color: #333; margin: 0; padding: 20px; }

        /* Header / Logo */
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; border-bottom: 2px solid #3b5998; padding-bottom: 10px; }
        .header-table td { vertical-align: middle; }
        .logo { max-height: 70px; width: auto; }
        .company-details { text-align: right; }
        .company-details h2 { margin: 0; font-size: 20px; color: #3b5998; }
        .company-details p { margin: 2px 0; font-size: 12px; color: #555; line-height: 1.4; }

        .title { text-align: center; font-size: 16px; font-weight: bold; margin: 20px 0; text-transform: uppercase; background: #f0f4f8; padding: 10px; border-radius: 4px; }

        /* Employee Details Table */
        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .details-table td { padding: 6px 8px; border-bottom: 1px solid #eee; }
        .details-table td.label { font-weight: bold; color: #555; width: 20%; }
        .details-table td.value { width: 30%; }

        /* Earnings & Deductions Side by Side */
        .salary-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .salary-table th { background: #3b5998; color: #fff; padding: 8px; text-align: left; font-size: 13px; }
        .salary-table td { padding: 6px 8px; border-bottom: 1px solid #eee; }
        .salary-table .amount { text-align: right; }
        .salary-table .total-row { font-weight: bold; background: #f8f9fa; }

        /* Net Salary Highlight */
        .net-salary-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .net-salary-table .label { background: #e2e8f0; font-size: 15px; font-weight: bold; padding: 12px; text-align: left; width: 50%; }
        .net-salary-table .amount { background: #e2e8f0; font-size: 16px; font-weight: bold; color: #2f855a; padding: 12px; text-align: right; }
        .net-salary-table .words-row td { background: #f8f9fa; padding: 10px 12px; font-size: 12px; color: #555; font-style: italic; border: 1px solid #e2e8f0; }

        /* Footer */
        .footer { margin-top: 40px; text-align: center; font-size: 11px; color: #718096; border-top: 1px solid #cbd5e0; padding-top: 10px; }
    </style>
</head>
<body>

    <!-- Header with Logo -->
    <table class="header-table">
        <tr>
            <td width="30%">
                <!-- Logo Path -->
                <img src="{{ storage_path('app/public/company/logo.png') }}" class="logo" alt="Logo">
            </td>
            <td width="70%" class="company-details">
                <!-- HARDCODED SGT SOLUTIONS DETAILS -->
                <h2>SGT Solutions Pvt Ltd</h2>
                <p>
                    New 533, Old 124, MKN Rd, First floor,<br>
                    Alandur, Chennai, Tamil Nadu 600016
                </p>
            </td>
        </tr>
    </table>

    <div class="title">Payslip for the month of {{ date('F', mktime(0, 0, 0, $payslip->month, 10)) }} {{ $payslip->year }}</div>

    <!-- Employee Details -->
    <table class="details-table">
        <tr>
            <td class="label">Employee Name</td>
            <td class="value">{{ $payslip->employee->user->name }}</td>
            <td class="label">Employee Code</td>
            <td class="value">{{ $payslip->employee->employee_code }}</td>
        </tr>
        <tr>
            <td class="label">Department</td>
            <td class="value">{{ $payslip->employee->department ?? 'N/A' }}</td>
            <td class="label">Designation</td>
            <td class="value">{{ $payslip->employee->designation ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Bank Name</td>
            <td class="value">{{ $payslip->employee->bank_name ?? 'N/A' }}</td>
            <td class="label">Account Number</td>
            <td class="value">{{ $payslip->employee->account_number ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">UAN</td>
            <td class="value">{{ $payslip->employee->uan_number ?? 'N/A' }}</td>
            <td class="label">ESI</td>
            <td class="value">{{ $payslip->employee->esi_number ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Paid Date</td>
            <td class="value">{{ $payslip->paid_date ? $payslip->paid_date->format('d M, Y') : 'N/A' }}</td>
            <td class="label">Working Days</td>
            <td class="value">{{ $payslip->working_days }} Days</td>
        </tr>
    </table>

    <!-- Earnings & Deductions Split -->
    <table class="salary-table">
        <thead>
            <tr>
                <th width="35%">Earnings</th>
                <th width="15%" class="amount">Amount (Rs.)</th> <!-- CHANGED TO Rs. -->
                <th width="35%">Deductions</th>
                <th width="15%" class="amount">Amount (Rs.)</th> <!-- CHANGED TO Rs. -->
            </tr>
        </thead>
        <tbody>
            <tr>
                <!-- Earnings Side -->
                <td>Basic Salary</td>
                <td class="amount">{{ number_format($payslip->gross_salary, 2) }}</td>

                <!-- Deductions Side -->
                <td>Provident Fund (PF)</td>
                <td class="amount">0.00</td>
            </tr>
            <tr>
                <td>HRA</td>
                <td class="amount">0.00</td>

                <td>ESI (Employee State Insurance)</td>
                <td class="amount">0.00</td>
            </tr>
            <tr>
                <td>Other Allowances</td>
                <td class="amount">0.00</td>

                <td>Loss of Pay (LOP: {{ $payslip->lop_days }} Days)</td>
                <td class="amount">{{ number_format($payslip->deductions, 2) }}</td>
            </tr>
            <tr>
                <td>Bonus / Incentives</td>
                <td class="amount">0.00</td>

                <td>Other Deductions</td>
                <td class="amount">0.00</td>
            </tr>

            <!-- Totals Row -->
            <tr class="total-row">
                <td>Total Earnings (Gross)</td>
                <td class="amount">{{ number_format($payslip->gross_salary, 2) }}</td>

                <td>Total Deductions</td>
                <td class="amount">{{ number_format($payslip->deductions, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Net Salary Highlight & Words -->
    <table class="net-salary-table">
        <tr>
            <td class="label">Net Salary Payable</td>
            <!-- CHANGED TO Rs. -->
            <td class="amount">Rs. {{ number_format($payslip->net_salary, 2) }}</td>
        </tr>
        <tr class="words-row">
            <td colspan="2">
                <strong>Amount in Words:</strong> {{ numberToWords($payslip->net_salary) }}
            </td>
        </tr>
    </table>

    <div class="footer">
        This is a computer-generated payslip and does not require a signature.<br>
        Generated on {{ now()->format('d M, Y H:i A') }}
    </div>

</body>
</html>
