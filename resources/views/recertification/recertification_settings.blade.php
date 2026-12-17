@php $layout = 'layouts.super_user_layout'; @endphp

@extends($layout)
@section('title', 'Recertification Settings')
@section('content_page')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Recertification Settings</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active">Recertification Settings</li>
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
                                <h3 class="card-title">Recertification Settings Module</h3>
                            </div>

                            <ul class="nav nav-tabs" id="recertSettingsTab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="tuCalendar-tab" data-toggle="tab" href="#tuCalendar" role="tab" aria-controls="tuCalendar" aria-selected="true">
                                        TU Calendar Settings
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="recertType-tab" data-toggle="tab" href="#recertType" role="tab" aria-controls="recertType" aria-selected="false">
                                        Attributes / Variable Settings
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="station-tab" data-toggle="tab" href="#stationSettings" role="tab" aria-controls="stationSettings" aria-selected="false">
                                        Station Settings
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link" id="grrSeries-tab" data-toggle="tab" href="#grrSeries" role="tab" aria-controls="grrSeries" aria-selected="false">
                                        Series Name Settings
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content mt-3">

                                <!-- TU Calendar Settings -->
                                <div class="tab-pane fade show active" id="tuCalendar" role="tabpanel" aria-labelledby="tuCalendar-tab">
                                    <div class="card-body pt-0">
                                        <div class="mb-3" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddTuCalendarModal">
                                                <i class="fa fa-plus"></i> Add TU Calendar
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblTuCalendar" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Section</th>
                                                        <th class="text-center">Recertification Type</th>
                                                        <th class="text-center">Month</th>
                                                        <th class="text-center">Year</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Attributes / Variable Settings -->
                                <div class="tab-pane fade" id="recertType" role="tabpanel" aria-labelledby="recertType-tab">
                                    <div class="card-body pt-0">
                                        <div class="callout callout-info">
                                            <h5><i class="fas fa-info-circle mr-1"></i> Attributes / Variable Settings</h5>
                                            <p class="mb-0">Set the description, purpose and instruction used for each recertification type.</p>
                                        </div>

                                        <div class="mb-3" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddRecertTypeModal">
                                                <i class="fa fa-plus"></i> Add Setting
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblRecertType" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Recertification Type</th>
                                                        <th class="text-center">Description</th>
                                                        <th class="text-center">Purpose</th>
                                                        <th class="text-center">Instruction</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Station Settings -->
                                <div class="tab-pane fade" id="stationSettings" role="tabpanel" aria-labelledby="station-tab">
                                    <div class="card-body pt-0">
                                        <div class="mb-3" style="float: right;">
                                            <button type="button" class="btn btn-dark" id="btnShowAddStationModal">
                                                <i class="fa fa-plus"></i> Add Station
                                            </button>
                                        </div>

                                        <br><br>

                                        <div class="table-responsive">
                                            <table id="tblStation" class="table table-bordered table-striped table-hover" style="width:100%;">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">Action</th>
                                                        <th class="text-center">Station</th>
                                                        <th class="text-center">Detailed Station</th>
                                                        <th class="text-center">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Series Name Settings -->
                                <div class="tab-pane fade" id="grrSeries" role="tabpanel" aria-labelledby="grrSeries-tab">

                                    <div class="mr-2" style="float: right;">
                                        <button type="button" class="btn btn-dark" id="btnShowAddGRRSeriesModal">
                                            <i class="fa fa-plus"></i> Add Series Name
                                        </button>
                                    </div>

                                    <br><br>

                                    <div class="table-responsive">
                                        <table id="tblGRRSeries" class="table table-bordered table-striped table-hover" style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th class="text-center">Action</th>
                                                    <th class="text-center">Section</th>
                                                    <th class="text-center">Series Name</th>
                                                    <th class="text-center">Type</th>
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
        </section>
    </div>

    <div class="modal fade" id="modalAddGRRSeries">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit Series Name</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formGRRSeries" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtGRRSeriesId">

                        <div class="form-group">
                            <label>Section</label>
                            <select class="form-control select2bs5" name="section" id="seriesSection" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                                @foreach (\App\Model\GrrSettings::SECTIONS as $sectionOption)
                                    <option value="{{ $sectionOption }}">{{ $sectionOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Type</label>
                            <select class="form-control select2bs5" name="type" id="seriesType" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                                <option value="Variable">Variable</option>
                                <option value="Attribute">Attribute</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Series Name</label>
                            <input type="text" class="form-control" name="series_name" id="seriesName" maxlength="255" placeholder="Enter Series Name" required>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveGRRSeries" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddStation">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit Station</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formStation" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtStationId">

                        <div class="form-group">
                            <label>Station</label>
                            <input type="text" class="form-control" name="station" id="stationName" maxlength="255" required>
                        </div>

                        <div class="form-group">
                            <label>Detailed Station</label>
                            <input type="text" class="form-control" name="detailed_station" id="detailedStationName" maxlength="255" required>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveStation" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAddTuCalendar">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit TU Calendar</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formTuCalendar" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtTuCalendarId">

                        <div class="form-group">
                            <label>Section</label>
                            <select class="form-control select2bs5" name="section" id="tuSection" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                                @foreach ($sections as $sectionOption)
                                    <option value="{{ $sectionOption }}">{{ $sectionOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Recertification Type</label>
                            <select class="form-control select2bs5" name="recertification_type" id="tuType" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                                @foreach ($types as $typeOption)
                                    <option value="{{ $typeOption }}">{{ $typeOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Month</label>
                                    <select class="form-control select2bs5" name="month" id="tuMonth" style="width: 100%;" required>
                                        <option value="" disabled selected>Select One</option>
                                        @foreach ($months as $monthNumber => $monthName)
                                            <option value="{{ $monthNumber }}">{{ $monthName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>Year</label>
                                    <input type="number" class="form-control" name="year" id="tuYear" min="2000" max="2100" step="1" placeholder="e.g. {{ date('Y') }}" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveTuCalendar" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modalAddRecertType">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add/Edit Attributes / Variable Setting</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="formRecertType" autocomplete="off">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="id" id="txtRecertTypeId">

                        <div class="form-group">
                            <label>Recertification Type</label>
                            <select class="form-control select2bs5" name="recertification_type" id="recertTypeSelect" style="width: 100%;" required>
                                <option value="" disabled selected>Select One</option>
                                @foreach ($types as $typeOption)
                                    <option value="{{ $typeOption }}">{{ $typeOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea class="form-control" rows="3" name="description" id="recertDescription"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Purpose</label>
                            <textarea class="form-control" rows="3" name="purpose" id="recertPurpose"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Instruction</label>
                            <textarea class="form-control" rows="4" name="instruction" id="recertInstruction"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveRecertType" class="btn btn-dark"><i class="fa fa-check"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
