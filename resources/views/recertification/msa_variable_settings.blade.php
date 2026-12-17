@php $layout = 'layouts.super_user_layout'; @endphp

@extends($layout)
@section('title', 'MSA Variable Settings')
@section('content_page')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>MSA Variable Settings</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active">MSA Variable Settings</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="card card-dark">
                            <div class="card-header">
                                <h3 class="card-title">MSA Variable Settings Module</h3>
                            </div>
                            <div class="card-body">
                                <ul class="nav nav-tabs" id="msaSettingsTab" role="tablist">

                                    <li class="nav-item">
                                        <a class="nav-link active" id="msaAccuracy-tab" data-toggle="tab" href="#msaAccuracyPane" role="tab" aria-controls="msaAccuracyPane" aria-selected="true">
                                            Accuracy Level Settings
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link" id="msaPosition-tab" data-toggle="tab" href="#msaPositionPane" role="tab" aria-controls="msaPositionPane" aria-selected="false">
                                            Position Settings
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link" id="msaParameter-tab" data-toggle="tab" href="#msaParameterPane" role="tab" aria-controls="msaParameterPane" aria-selected="false">
                                            Parameter Settings
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link" id="msaSample-tab" data-toggle="tab" href="#msaSample" role="tab" aria-controls="msaSample" aria-selected="false">
                                            MSA Sample Settings
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link" id="msaExam-tab" data-toggle="tab" href="#msaExamPane" role="tab" aria-controls="msaExamPane" aria-selected="false">
                                            MSA Questionnaire Settings
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content mt-3">
                                    <!-- Accuracy Level Settings -->
                                    <div class="tab-pane fade show active" id="msaAccuracyPane" role="tabpanel" aria-labelledby="msaAccuracy-tab">
                                        <div class="mr-2" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddMsaAccuracyModal">
                                                <i class="fa fa-plus"></i> Add Accuracy Level
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblMsaAccuracy" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Level</th>
                                                        <th class="text-center">Tolerance Range</th>
                                                        <th class="text-center">Remark</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>

                                    </div>

                                    <!-- Position Settings -->
                                    <div class="tab-pane fade" id="msaPositionPane" role="tabpanel" aria-labelledby="msaPosition-tab">
                                        <div class="mr-2" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddMsaPositionModal">
                                                <i class="fa fa-plus"></i> Add Position
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblMsaPosition" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Position</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Parameter Settings -->
                                    <div class="tab-pane fade" id="msaParameterPane" role="tabpanel" aria-labelledby="msaParameter-tab">
                                        <div class="mr-2" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddMsaParameterModal">
                                                <i class="fa fa-plus"></i> Add Parameter
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblMsaParameter" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Parameter</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- MSA Sample Settings -->
                                    <div class="tab-pane fade" id="msaSample" role="tabpanel" aria-labelledby="msaSample-tab">
                                        <div class="mr-2" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddMsaSampleModal">
                                                <i class="fa fa-plus"></i> Add MSA Sample
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblMsaSample" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">MSA No.</th>
                                                        <th class="text-center">Position</th>
                                                        <th class="text-center">Type</th>
                                                        <th class="text-center">Section</th>
                                                        <th class="text-center">Series Name</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- MSA Questionnaire Settings (examination info) -->
                                    <div class="tab-pane fade" id="msaExamPane" role="tabpanel" aria-labelledby="msaExam-tab">
                                        <div class="mr-2" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddMsaExamModal">
                                                <i class="fa fa-plus"></i> Add MSA Questionnaire Settings
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblMsaExam" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Section</th>
                                                        <th class="text-center">MSA No.</th>
                                                        <th class="text-center">Series Name</th>
                                                        <th class="text-center">Position</th>
                                                        <th class="text-center">Employee</th>
                                                        <th class="text-center">Station</th>
                                                        <th class="text-center">Venue</th>
                                                        <th class="text-center">Exam Status</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="modal fade" id="modalAddMsaExam" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit MSA Questionnaire Settings</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formMsaExam" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtMsaExamId">
                        {{-- MSA examinations are always Variable; only used to look up the Variable Settings --}}
                        <input type="hidden" id="msaExamRecertType" value="Variable">

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Section</label>
                                    <select class="form-control select2bs5" name="section" id="msaExamSection" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                        <option value="TS-F1">TS-F1</option>
                                        <option value="TS-F3">TS-F3</option>
                                        <option value="CN">CN</option>
                                        <option value="CN-F3">CN-F3</option>
                                        <option value="PPD-CN">PPD-CN</option>
                                        <option value="PPD-TS">PPD-TS</option>
                                        <option value="PPD-F3">PPD-F3</option>
                                        <option value="YF">YF</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>MSA Sample / Series Name</label>
                                    <select class="form-control select2bs5" name="series_id" id="msaExamSeries" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Position</label>
                                    <select class="form-control select2bs5" name="position_id" id="msaExamPosition" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>MSA No. (Magplate)</label>
                                    <input type="text" class="form-control" id="msaExamMagplateNo" readonly>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>MSA No. (Sockets)</label>
                                    <input type="text" class="form-control" id="msaExamSocketsNo" readonly>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <small class="form-text text-muted mb-3">The employees take both the Magplate and the Sockets examination of the position.</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Employees</label>
                                    <select class="form-control select2bs5" name="employee[]" id="msaExamEmployee" multiple="multiple" style="width: 100%;" required>
                                    </select>
                                    <small class="form-text text-muted">Select the series and position first. Employees already in an unfinished examination of that series and position are not listed.</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Station (Product Line)</label>
                                    <select class="form-control select2bs5" name="station" id="msaExamStation" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Venue</label>
                                    <select class="form-control select2bs5" name="venue" id="msaExamVenue" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Conducted By</label>
                                    <select class="form-control select2bs5" name="conducted_by" id="msaExamConductedBy" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Checked By <small class="text-muted">(max 2)</small></label>
                                    <select class="form-control select2bs5" name="checked_by[]" id="msaExamCheckedBy" multiple="multiple" style="width: 100%;" required>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="callout callout-info">
                                    <h5><i class="fas fa-envelope mr-1"></i> Concerned Personnel/s</h5>
                                    <p class="text-muted mb-2">They are emailed when an employee fails the 2nd take and is about to start the 3rd take.</p>
                                    <div class="form-group mb-0">
                                        <select class="form-control" name="superior[]" id="msaExamSuperior" multiple="multiple" style="width: 100%;" required>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea class="form-control" rows="3" name="exam_description" id="msaExamDescription"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Purpose</label>
                                    <textarea class="form-control" rows="3" name="exam_purpose" id="msaExamPurpose"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Instruction</label>
                                    <textarea class="form-control" rows="3" name="exam_instruction" id="msaExamInstruction"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveMsaExam" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddMsaSample" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit MSA Sample</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formMsaSample" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtMsaSampleId">

                        <div class="form-group">
                            <label>MSA No.</label>
                            <input type="text" class="form-control" name="msa_no" id="msaNo" maxlength="255" placeholder="Enter MSA No." required>
                        </div>

                        <div class="form-group">
                            <label>Position</label>
                            <select class="form-control select2bs5" name="position_id" id="msaPosition" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Type</label>
                            <select class="form-control select2bs5" name="type" id="msaType" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                                <option value="Magplate">Magplate</option>
                                <option value="Sockets">Sockets</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Series Name</label>
                            <select class="form-control select2bs5" name="series_id" id="msaSeries" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveMsaSample" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddMsaPosition" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit Position</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formMsaPosition" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtMsaPositionId">

                        <div class="form-group">
                            <label>Position</label>
                            <input type="text" class="form-control" name="position" id="msaPositionName" maxlength="255" placeholder="Enter Position" required>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveMsaPosition" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddMsaParameter" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit Parameter</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formMsaParameter" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtMsaParameterId">

                        <div class="form-group">
                            <label>Parameter</label>
                            <input type="text" class="form-control" name="parameter" id="msaParameterName" maxlength="255" placeholder="Enter Parameter" required>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveMsaParameter" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddMsaAccuracy" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit Accuracy Level</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formMsaAccuracy" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtMsaAccuracyId">

                        <div class="form-group">
                            <label>Level</label>
                            <input type="text" class="form-control" name="level" id="msaAccLevel" maxlength="255" placeholder="e.g. Level 1" required>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Tolerance From (+/-)</label>
                                    <input type="number" class="form-control" name="tolerance_from" id="msaAccFrom" step="0.001" min="0" placeholder="0.000" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Tolerance To (+/-)</label>
                                    <input type="number" class="form-control" name="tolerance_to" id="msaAccTo" step="0.001" min="0" placeholder="0.004" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Remark</label>
                            <select class="form-control" name="remark" id="msaAccRemark" required>
                                <option value="" disabled selected>Select One</option>
                                @foreach (\App\Model\MsaAccuracyLevelSettings::REMARKS as $remarkOption)
                                    <option value="{{ $remarkOption }}">{{ $remarkOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="text-muted">Range: <strong id="msaAccPreview"></strong></div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveMsaAccuracy" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <div class="modal fade" id="modalViewMsaQuestionnaire">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-list-alt"></i> MSA Questionnaire Information</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body bg-light">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Position - Series Name</label>
                                <input type="text" class="form-control" id="viewMsaSample" readonly>
                                <input type="hidden" id="viewMsaSampleId">
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-body">
                            {{-- <label class="mb-1">Picture <small class="text-muted">(uploaded once for this sample)</small></label> --}}
                            <div id="msaSampleImageWrap" class="mb-2 text-center" style="display:none;">
                                <a id="msaSampleImageLink" href="#" target="_blank">
                                    <img id="msaSampleImage" src="" alt="MSA sample picture" class="img-thumbnail msa-picture">
                                </a>
                            </div>
                            <div class="d-flex align-items-center">
                                <input type="file" class="form-control-file" id="msaSampleImageInput" accept="image/png,image/jpeg,image/gif,image/webp">
                                <button type="button" class="btn btn-dark btn-sm ml-2 text-nowrap" id="btnUploadMsaSampleImage">
                                    <i class="fa fa-upload"></i> <span id="msaSampleImageBtnText">Upload</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="mb-0">
                                Questionnaire Items
                                <span class="badge badge-secondary ml-1" id="msaQuestionnaireCount">0</span>
                            </h5>
                            <small class="text-muted">
                                <i class="fas fa-grip-vertical"></i> Drag the handle to reorder. The new order is saved automatically.
                            </small>
                        </div>

                        <button type="button" class="btn btn-dark" id="btnShowAddMsaQuestionnaireModal">
                            <i class="fa fa-plus"></i> Add MSA Questionnaire
                        </button>
                    </div>

                    <div id="msaQuestionnaireLoading" class="text-center text-muted py-5" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i> Loading questionnaire...
                    </div>

                    <div id="msaQuestionnaireEmpty" class="msa-q-empty text-center text-muted" style="display:none;">
                        <i class="fas fa-clipboard-list fa-2x mb-2"></i>
                        <div>No questionnaire items yet. Click <strong>Add MSA Questionnaire</strong> to create one.</div>
                    </div>

                    <div id="msaQuestionnaireList" class="msa-q-list"></div>

                    <div id="msaQuestionnaireInactiveWrap" style="display:none;">
                        <h6 class="text-muted mt-4 mb-2">
                            <i class="fas fa-ban"></i> Inactive
                            <small>(not numbered &mdash; enabling an item adds it back at the end of the sequence)</small>
                        </h6>
                        <div id="msaQuestionnaireInactiveList"></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddMsaQuestionnaire" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit MSA Questionnaire Info</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formMsaQuestionnaire" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="msa_sample_id" id="msaQSampleId">
                        <input type="hidden" name="questionnaire_id" id="msaQuestionnaireId">

                        <div id="msaQPictureWrap" class="text-center mb-3" style="display:none;">
                            <img id="msaQPicture" src="" alt="MSA sample picture" class="img-thumbnail msa-picture">
                        </div>

                        <div class="form-group" id="msaQParameterGroup" style="display:none;">
                            <label>Parameter</label>
                            <select class="form-control" name="parameter_id" id="msaQParameter" style="width: 100%;">
                                <option value="">-- Select Parameter --</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Reference</label>
                            <input type="text" class="form-control" name="reference" id="msaQReference" maxlength="255" required>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveMsaQuestionnaire" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .msa-picture { width: 100%; max-width: 100%; max-height: 70vh; object-fit: contain; }
        .msa-q-card { display: flex; align-items: stretch; background: #fff; border: 1px solid #dee2e6; border-left: 4px solid #28a745; border-radius: .35rem; box-shadow: 0 1px 2px rgba(0,0,0,.06); margin-bottom: .75rem; transition: box-shadow .15s ease; }
        .msa-q-card:hover { box-shadow: 0 3px 8px rgba(0,0,0,.1); }
        .msa-q-card.is-inactive { border-left-color: #dc3545; background: #f8f9fa; }
        .msa-q-card.is-inactive .msa-q-body { opacity: .6; }
        .msa-q-handle, .msa-q-handle-spacer { display: flex; align-items: center; justify-content: center; width: 2.25rem; flex: 0 0 2.25rem; border-right: 1px solid #f1f3f5; user-select: none; }
        .msa-q-handle { color: #adb5bd; cursor: grab; }
        .msa-q-handle:hover { color: #343a40; background: #f1f3f5; }
        .msa-q-handle:active { cursor: grabbing; }
        .msa-q-handle-spacer { color: #dc3545; }
        .msa-q-number { display: flex; align-items: center; justify-content: center; flex: 0 0 3rem; font-size: 1.15rem; font-weight: 600; color: #343a40; }
        .msa-q-body { display: grid; grid-template-columns: 1.5fr 1.5fr 1fr; gap: .75rem 1rem; align-items: center; flex: 1 1 auto; min-width: 0; padding: .75rem 1rem; }
        @media (max-width: 767.98px) { .msa-q-body { grid-template-columns: 1fr 1fr; } }
        .msa-q-field { min-width: 0; }
        .msa-q-label { display: block; font-size: .7rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #6c757d; margin-bottom: .1rem; }
        .msa-q-value { word-break: break-word; min-height: 1.5rem; }
        .msa-q-actions { display: flex; align-items: center; padding: 0 .75rem; white-space: nowrap; }
        .msa-q-card.ui-sortable-helper { box-shadow: 0 10px 24px rgba(0,0,0,.22); border-color: #007bff; cursor: grabbing; opacity: .95; }
        .msa-q-placeholder { border: 2px dashed #007bff; border-radius: .35rem; background: rgba(0,123,255,.07); margin-bottom: .75rem; visibility: visible !important; }
        .msa-q-empty { border: 2px dashed #ced4da; border-radius: .35rem; padding: 2.5rem 1rem; background: #fff; }
        .msa-q-list.is-saving { pointer-events: none; opacity: .75; }
    </style>
@endsection

@section('js_content')
    <!-- jQuery UI (Sortable) - bundled with the template, loaded only on this page -->
    <script>var bsTooltip = $.fn.tooltip, bsButton = $.fn.button;</script>
    <script src="{{ asset('public/template/plugins/jquery-ui/jquery-ui.min.js') }}"></script>
    <script>$.fn.tooltip = bsTooltip; $.fn.button = bsButton;</script>
@endsection
