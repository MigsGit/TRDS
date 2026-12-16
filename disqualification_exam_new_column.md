New request for the Disqualification Exam module (the copy of the Theoretical Exam module: Questionnaire, Examination, Exam Result, Exam Title). Read the current code first. Keep the code simple and do not refactor anything outside this item. Do not change the original Theoretical Exam module or its tables. Where this conflicts with something agreed earlier, this message wins, and you tell me what changed in your summary.

## Request
Add a Training Venue dropdown to the disqualification_exam blade, and save the selected venue in the disqualification_exam_results table.

- The dropdown is named training_venue. It is a dropdown select, no radio buttons or checkboxes.
- Its options come from the dropdown_masters and dropdown_master_details tables.
- The value saved is the id of the selected row in dropdown_master_details. The label shown to the user is the venue name from that row.
- Add a column named training_venue to the disqualification_exam_results table to store that id.

## Reference structure (partial, from me)
dropdown_masters: id = 11, statu(s) = 1, dropdown_masters = "Venue", category = "Training Record Update", deleted_at = NULL.
dropdown_master_details: dropdown_masters_id = 11, deleted_at = NULL. I did not list the other columns of this table. Find them yourself.

## Step 1: Check first (no changes yet)
Look at the real structure and code, then tell me:
1. The exact columns and types of dropdown_masters and dropdown_master_details (the id type, the column that holds the venue name or value, any status or sort column, and the soft delete column), and the existing models for them, if any. Check whether the project already has a model or a helper that reads dropdown_masters, and how other modules load a dropdown from it. Follow the same way.
2. How the master "Venue" should be identified in the query. The id 11 may be different in another environment, so do not hardcode the id if you can avoid it. Propose using the master name "Venue" with the category "Training Record Update" (and status active), or a constant in one obvious place. Tell me which you chose and why.
3. The data type of disqualification_exam_results (id and other columns), and the order and place where the new column fits. The new column must have the same type as dropdown_master_details.id, so a foreign key is possible. If you recommend a foreign key to dropdown_master_details, say so. Mind the soft deletes: a soft-deleted venue must not break old results. If a foreign key causes problems, a plain indexed column is acceptable. Tell me which one you recommend and ask me.
4. Where the exam result is created and updated (controller methods, JS, views, the DataTables list, the PDFs such as examination_result_pdf, and any other place that shows or edits an exam result), and where the training venue should appear.

## Step 2: Build
Build it without waiting for me, unless Step 1 finds something unclear or in conflict. In that case, stop and ask me.

- Migration: a new migration with a working down() that adds the training_venue column to disqualification_exam_results. It is nullable, so the existing rows stay valid. Do not edit migrations that were already run. Put it in the same style as my other migrations.
- Backend: load the active venues (the details of the Venue master, not soft-deleted, active status, sorted by name) in one query, and pass them to the blade or return them from a small endpoint, following the pattern the module already uses. Saving the exam result stores the selected detail id. The backend must check that the id belongs to the Venue master and is not soft-deleted, and reject anything else, even if the client sends it. Add the column to the model's fillable list.
- Front end: add the training_venue dropdown to the disqualification_exam blade, in a place that fits the existing form, with a clear label ("Training Venue") and a "Select venue" placeholder. Use a DOM id and name that are unique to the disqualification module, as in the copy, so nothing can fire the original module's handlers. Add the JS in the module's own file. Reset the dropdown with the rest of the form, and fill it when an existing result is loaded for viewing or editing.
- Required or optional: I have not said. Make it required on new exams, and tell me so I can change it. Do not make old results invalid.
- Show the venue name (not the id) in the places where the exam result is shown, such as the exam result list, the result page and the PDF, if they have a fitting spot. List the ones you changed. Do not redesign any of them.
- Do not change Personnel Disqualification Part 4 in this step. If it reads the exam result and the new field is useful there, tell me and do not change it.

## Deliver
Give me: the files changed, the new migration, the answers to Step 1, how to test it (the dropdown loads only active Venue options, saving stores the detail id, the name shows after reload, an invalid id is rejected, a soft-deleted venue does not break an old result, reset works), any assumptions, and open questions. If something conflicts with the code or an earlier item, ask me before changing it.