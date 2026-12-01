@extends('layouts.app')

@section('title', 'Ticket & Email Exporter')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Export Tickets &amp; Emails</h3>
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('ticketexporter.download') }}">
                        {{ csrf_field() }}

                        <div class="form-group">
                            <label for="mailbox_id">Filter by Mailbox</label>
                            <select name="mailbox_id" id="mailbox_id" class="form-control">
                                <option value="">-- All Mailboxes --</option>
                                @foreach($mailboxes as $mailbox)
                                    <option value="{{ $mailbox->id }}">{{ $mailbox->name }} ({{ $mailbox->email }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="user_id">Filter by Assigned User</label>
                            <select name="user_id" id="user_id" class="form-control">
                                <option value="">-- All Users --</option>
                                <option value="unassigned">Unassigned Tickets Only</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->getFullName() }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="include_notes" value="1" checked>
                                Include Internal Notes
                            </label>
                        </div>

                        <hr>

                        <button type="submit" class="btn btn-primary">
                            <i class="glyphicon glyphicon-download-alt"></i> Download CSV Export
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
