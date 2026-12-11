New change for the Disqualification Exam module (the copy of the Theoretical Exam module: Questionnaire, Examination, Exam Result, Exam Title). Read the current code first. Keep the code simple and do not refactor anything outside this item. Do not change the original Theoretical Exam module or anything that reads the original tables. Where this conflicts with something agreed earlier, this message wins, and you tell me what changed in your summary.

## Request
The Disqualification Exam currently gets the Training Request Control No. (from TrainingRequest / TrainingRequestDetails). Change it so the exam is linked to the Disqualification Control No. instead, the control number of a record in the Personnel Disqualification module (format PD-{section}-{mmyy}-{count}, stored in the p1_personnel_disqualifications table).

## Step 1: Show me where it is used (no changes yet)
Search the Disqualification Exam module only (the controllers, models, views, JS, routes, PDFs and the disqualification_* tables and migrations) and list every place that uses the training request control number or the TrainingRequest / TrainingRequestDetails data. For each place tell me the file and what it does (a dropdown or search, a stored column, a DataTables column, a filter, a validation rule, a PDF field, a JS variable, a label). Also tell me:
1. Which disqualification_* column stores it now (for example the exam result tables), its type, and whether a foreign key or index uses it.
2. Whether the new tables already contain rows that use it.
3. What other data the exam takes from the training request (for example the employee, section, department or position), because that data must now come from the disqualification record.
4. Whether Personnel Disqualification Part 4 or anything else reads the exam by this field.

## Step 2: Decide before building (STOP and ask me)
After Step 1, stop and ask me these, with your recommendation for each:
1. Which disqualification records can be chosen for an exam? My suggestion: records that are in status 4 (Examination Result), not Cancelled or Done, and not yet linked to an exam. Do not decide it on your own.
2. Can the same control number have more than one exam (for example a first take and a second take), or only one exam record with up to two takes? Check how the current exam stores takes.
3. Which fields should be copied from the disqualification record, for example the employee name and number, section, station and designation. List what the exam needs and what the record has, and tell me what is missing.
4. Rename the stored column and the labels everywhere, from training request control no to disqualification control no. Confirm the new column name you propose.

## Step 3: Build (after I confirm)
- Replace the training request control no with the Disqualification Control No. in the dropdown or search, the stored column, the filters, the DataTables columns, the PDFs, the labels, the validation and the JS of the Disqualification Exam module. The user selects a disqualification control number and the related fields fill in automatically and are read-only, as the exam does now. Use the exact field names and DOM ids already