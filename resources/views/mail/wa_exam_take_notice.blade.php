<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{ margin:0; padding:0; background:#ffffff; font-family: Arial, Helvetica, sans-serif; }
.container{ max-width:700px; margin:auto; }
.header{ text-align:center; padding:20px 15px 5px; }
.title{ text-align:center; font-size:18px; font-weight:bold; }
.text-center{ text-align:center; }
.details{ margin:auto; font-size:12px; }
.details td{ padding:4px 8px; vertical-align:top; }
.footer{ font-size:11px; line-height:1.5; padding:15px; }
</style>
</head>
<body>
<div class="container">

    <div class="header">
        <h2>Training Records Database System</h2>
    </div>

    <div class="title">
        Work Assignment Examination - {{ $takeLabel }} Take Notice
    </div>

    <br>

    <div class="text-center" style="font-size:13px;">
        <p>Hi <strong>{{ $recipientNames }}</strong>,</p>
        <p>Good day!</p>
        <p>
            <strong>{{ $employeeName }}</strong> has completed the <strong>{{ $takeLabel }} take</strong>
            of the Work Assignment Examination with a result of <strong>{{ $result }}</strong>. This is for your information.
        </p>

        <table class="details">
            <tr>
                <td><strong>Employee</strong></td>
                <td>{{ $employeeName }} ({{ $employeeNo }})</td>
            </tr>
            <tr>
                <td><strong>Exam</strong></td>
                <td>{{ $examTitle }}</td>
            </tr>
            <tr>
                <td><strong>Position</strong></td>
                <td>{{ $position }}</td>
            </tr>
            <tr>
                <td><strong>Takes</strong></td>
                <td>{{ $takesSummary }}</td>
            </tr>
            <tr>
                <td><strong>Date</strong></td>
                <td>{{ $date }}</td>
            </tr>
        </table>
    </div>

    <br>

    <p class="text-center" style="font-size:11px;">
        <strong><em>If you have any questions or concerns regarding this examination, please contact local 208.</em></strong>
    </p>

    <div class="footer">
        <strong>Notice of Disclaimer:</strong><br>
        This email contains confidential information intended solely for the designated recipient(s). If you have received this email in error, please notify the sender immediately and delete it from your system. Any unauthorized review, disclosure, copying, distribution, or use of its contents is strictly prohibited.
    </div>

</div>
</body>
</html>
