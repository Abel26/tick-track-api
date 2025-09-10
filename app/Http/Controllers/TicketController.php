<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Resources\TicketReplyResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketReply;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/tickets/index",
     *     summary="Get List of Tickets",
     *     tags={"Tickets"},
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="search", type="string", example="TIC-12345"),
     *             @OA\Property(property="status", type="string", example="open"),
     *             @OA\Property(property="priority", type="string", example="high"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of Tickets Retrieved Successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Data Tiket Berhasil Diambil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Ticket")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Unauthorized"),
     *             @OA\Property(property="data", type="null", example=null),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Terjadi Kesalahan"),
     *             @OA\Property(property="data", type="null", example=null),
     *             @OA\Property(property="error", type="string", example="Error details"),
     *         ),
     *     ),
     * )
     */
    public function index(Request $request) {
        try {
            $query = Ticket::query();

            $query->orderBy('created_at', 'desc');

            if($request->search) {
                $query->where('code', 'like', '%' . $request->search . '%')
                        ->orWhere('title', 'like', '%' . $request->search . '%');
            }

            if($request->status) {
                $query->where('status', $request->status);
            }

            if($request->priority) {
                $query->where('priority', $request->priority);
            }

            if(auth()->user()->role == 'user') {
                $query->where('user_id', auth()->user()->id);
            }

            $tickets = $query->get();

            return response()->json([
                'message' => 'Data Tiket Berhasil Diambil',
                'data' => TicketResource::collection($tickets),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'data'   => null, 
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/tickets/ticket",
     *     summary="Create a New Ticket",
     *     tags={"Tickets"},
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="title", type="string", example="Issue with login"),
     *             @OA\Property(property="description", type="string", example="I am unable to log in with my credentials."),
     *             @OA\Property(property="priority", type="string", example="high"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Ticket Created Successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Register Berhasil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="ticket", ref="#/components/schemas/Ticket")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Unauthorized"),
     *             @OA\Property(property="data", type="null", example=null),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Terjadi Kesalahan"),
     *             @OA\Property(property="data", type="null", example=null),
     *             @OA\Property(property="error", type="string", example="Error details"),
     *         ),
     *     ),
     * )
     */
    public function store(TicketStoreRequest $request) {
        $data = $request->validated();

        DB::beginTransaction();

        try {
            $ticket = new Ticket();
            $ticket->user_id = auth()->user()->id;
            $ticket->code = 'TIC-' . rand(10000, 99999);
            $ticket->title = $data['title'];
            $ticket->description = $data['description'];
            $ticket->priority = $data['priority'];
            $ticket->save();

            DB::commit();

            return response()->json([
                    'message' => 'Register Berhasil',
                    'data' => [
                        'ticket'  => new TicketResource($ticket),
                    ]
                ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'data'   => null, 
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/tickets/ticket/{code}",
     *     summary="Get Ticket Details",
     *     tags={"Tickets"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(
     *         name="code",
     *         in="path",
     *         required=true,
     *         description="Ticket code",
     *         @OA\Schema(type="string", example="TIC-12345")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Ticket Retrieved Successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Tiket berhasil ditemukan"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="ticket", ref="#/components/schemas/Ticket")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Anda tidak diperbolehkan mengakses tiket ini"),
     *             @OA\Property(property="data", type="null", example=null),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Ticket Not Found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Tiket tidak ditemukan"),
     *             @OA\Property(property="data", type="null", example=null),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Terjadi Kesalahan"),
     *             @OA\Property(property="data", type="null", example=null),
     *             @OA\Property(property="error", type="string", example="Error details"),
     *         ),
     *     ),
     * )
     */
    public function show($code) {
        try {
            $ticket = Ticket::where('code', $code)->first();

            if (!$ticket) {
                return response()->json([
                    'message' => 'Tiket tidak ditemukan',
                ], 404);
            }

            if (auth()->user()->role == 'user' && $ticket->user_id != auth()->user()->id) {
                return response()->json([
                    'message' => 'Anda tidak diperbolehkan mengakses tiket ini',
                ], 403);
            }

            return response()->json([
                'message' => 'Tiket berhasil ditemukan',
                'data' => new TicketResource($ticket),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'data'   => null, 
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/tickets/ticket-reply/{code}",
     *     summary="Add a Reply to a Ticket",
     *     tags={"Tickets"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(
     *         name="code",
     *         in="path",
     *         required=true,
     *         description="Ticket code",
     *         @OA\Schema(type="string", example="TIC-12345")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="content", type="string", example="This is a reply to the ticket."),
     *             @OA\Property(property="status", type="string", example="open", description="Required if the user is an admin. Possible values: open, in_progress, resolved."),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Reply Added Successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Balasan berhasil ditambahkan"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="reply", ref="#/components/schemas/TicketReply")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Validation Error"),
     *             @OA\Property(property="errors", type="object"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Anda tidak diperbolehkan membalas tiket ini"),
     *             @OA\Property(property="data", type="null", example=null),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Ticket Not Found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Tiket tidak ditemukan"),
     *             @OA\Property(property="data", type="null", example=null),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Terjadi Kesalahan"),
     *             @OA\Property(property="data", type="null", example=null),
     *             @OA\Property(property="error", type="string", example="Error details"),
     *         ),
     *     ),
     * )
     */
    public function storeReply(TicketReplyStoreRequest $request, $code) {
        $data = $request->validated();

        DB::beginTransaction();

        try {
            $ticket = Ticket::where('code', $code)->first();

            if (!$ticket) {
                return response()->json([
                    'message' => 'Tiket tidak ditemukan',
                ], 404);
            }

            if (auth()->user()->role == 'user' && $ticket->user_id != auth()->user()->id) {
                return response()->json([
                    'message' => 'Anda tidak diperbolehkan membalas tiket ini',
                ]);
            }

            $ticketReply = new TicketReply();
            $ticketReply->ticket_id = $ticket->id;
            $ticketReply->user_id = auth()->user()->id;
            $ticketReply->content = $data['content'];
            $ticketReply->save();

            if (auth()->user()->role == 'admin') {
                $ticket->status = $data['status'];
                if ($data['status'] == 'resolved') {
                    $ticket->compeleted_at = now();
                }
                $ticket->save();
            }

            DB::commit();

            return response()->json([
                'message' => 'Balasan berhasil ditambahkan',
                'data' => new TicketReplyResource($ticketReply),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
