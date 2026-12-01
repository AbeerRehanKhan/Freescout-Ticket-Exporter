<?php

namespace Modules\TicketExporter\Http\Controllers;

use App\Conversation;
use App\Mailbox;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->isAdmin()) {
                abort(403, 'Unauthorized. Only administrators can export tickets.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        $mailboxes = Mailbox::orderBy('name')->get();
        $users = User::orderBy('first_name')->get();

        return view('ticketexporter::index', compact('mailboxes', 'users'));
    }

    public function download(Request $request)
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $mailboxId = $request->input('mailbox_id');
        $userId = $request->input('user_id');
        $includeNotes = $request->has('include_notes');

        $filename = 'freescout_export_' . date('Y-m-d_His') . '.csv';

        $response = new StreamedResponse(function () use ($mailboxId, $userId, $includeNotes) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header Row
            fputcsv($handle, array(
                'Ticket Number',
                'Subject',
                'Status',
                'Mailbox',
                'Assigned User',
                'Customer Email',
                'Created At',
                'Message Type',
                'Sender',
                'Message Date',
                'Email Body (Plain Text)'
            ));

            // Type 1 = Customer, Type 2 = Agent Reply, Type 3 = Internal Note
            $allowedTypes = $includeNotes ? array(1, 2, 3) : array(1, 2);

            $query = Conversation::with(array('mailbox', 'user', 'customer', 'threads' => function ($q) use ($allowedTypes) {
                $q->whereIn('type', $allowedTypes)->orderBy('created_at', 'asc');
            }));

            if (!empty($mailboxId)) {
                $query->where('mailbox_id', $mailboxId);
            }

            if ($userId === 'unassigned') {
                $query->whereNull('user_id');
            } elseif (!empty($userId)) {
                $query->where('user_id', $userId);
            }

            $statuses = array(
                1 => 'Active',
                2 => 'Pending',
                3 => 'Closed',
                4 => 'Spam'
            );

            $threadTypes = array(
                1 => 'Customer Email',
                2 => 'Agent Reply',
                3 => 'Internal Note'
            );

            $query->chunk(200, function ($conversations) use ($handle, $statuses, $threadTypes) {
                foreach ($conversations as $conv) {
                    $mailboxName = $conv->mailbox ? $conv->mailbox->name : '';
                    $assignedUser = $conv->user ? $conv->user->getFullName() : 'Unassigned';
                    $customerEmail = $conv->customer ? $conv->customer->getMainEmail() : '';
                    $statusLabel = isset($statuses[$conv->status]) ? $statuses[$conv->status] : $conv->status;

                    if ($conv->threads->isEmpty()) {
                        fputcsv($handle, array(
                            $conv->number,
                            $conv->subject,
                            $statusLabel,
                            $mailboxName,
                            $assignedUser,
                            $customerEmail,
                            $conv->created_at,
                            'No Messages',
                            '',
                            '',
                            ''
                        ));
                        continue;
                    }

                    foreach ($conv->threads as $thread) {
                        $cleanBody = html_entity_decode(strip_tags(str_replace(array('<br>', '<br/>', '<br />', '</p>'), "\n", $thread->body)), ENT_QUOTES, 'UTF-8');
                        $cleanBody = trim(preg_replace("/\n{3,}/", "\n\n", $cleanBody));

                        $sender = '';
                        if ($thread->type == 1) {
                            $sender = $customerEmail;
                        } elseif ($thread->created_by_user_id && $thread->user) {
                            $sender = $thread->user->getFullName();
                        }

                        fputcsv($handle, array(
                            $conv->number,
                            $conv->subject,
                            $statusLabel,
                            $mailboxName,
                            $assignedUser,
                            $customerEmail,
                            $conv->created_at,
                            isset($threadTypes[$thread->type]) ? $threadTypes[$thread->type] : 'Other',
                            $sender,
                            $thread->created_at,
                            $cleanBody
                        ));
                    }
                }
            });

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }
}
