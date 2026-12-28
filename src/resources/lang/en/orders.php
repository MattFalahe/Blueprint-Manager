<?php

return [
    'refused' => [
        'no_recipe' => 'SeAT\'s data doesn\'t say what this blueprint builds, so there is no list for it.',
        'no_access' => 'That library isn\'t yours to do this in.',
        'no_character' => 'Your SeAT account has no linked character to act as.',
        'no_main' => 'Your SeAT account has no main character. Set one in your SeAT profile first.',
        'nobody' => 'That SeAT account or role no longer exists.',
        'closed' => 'This library isn\'t taking requests right now.',
        'not_orderable' => 'Copies of this blueprint can\'t be ordered here.',
        'too_many_runs' => 'A copy of this blueprint can have :max runs at most.',
        'too_many_lines' => 'A basket holds :max different blueprints at most. Send this one first.',
        'not_enough_free' => 'Only :count of these copies are free.',
        'copies_taken' => 'Somebody was quicker: some copies of :blueprint are no longer free. The list has been worked out again.',
        'copies_gone' => 'Some copies of :blueprint are no longer free. Change the amount or remove it, then send again.',
        'empty_basket' => 'Your basket is empty.',
        'destination_gone' => 'That place was removed. Pick another one.',
        'no_such_place' => 'SeAT doesn\'t know that place. Search for it again.',
        'moved_on' => 'This request has moved on since you opened it. Refresh to see where it is.',
        'job_taken' => 'That copy job isn\'t available for this request any more.',
    ],

    'done' => [
        'approved' => 'Approved.',
        'rejected' => 'Rejected.',
        'line_rejected' => 'That blueprint was rejected.',
        'ready' => 'Marked as ready to contract.',
        'delivered' => 'Marked as delivered.',
        'cancelled' => 'Your request was cancelled.',
        'deleted' => 'The request was deleted.',
        'job_linked' => 'The copy job is linked.',
        'job_unlinked' => 'The copy job is no longer linked.',
    ],

    'flags' => [
        'wrong_recipient' => 'The contract goes to :name, who isn\'t one of the requester\'s characters.',
        'items_differ' => ':name: :asked requested, :given in the contract.',
        'price_above' => 'The contract asks :asked ISK, the request was quoted :quoted ISK.',
        'key_reused' => 'The key is in more than one contract. Also in: :contracts.',
        'wrong_place' => 'The contract was made at :made, the request says :wanted.',
        'still_in_hangar' => ':count of the copies set aside are still in the hangar, so the contract may hold different ones.',
        'contract_failed_expired' => 'The contract expired. The copies are still owed.',
        'contract_failed_rejected' => 'The contract was rejected. The copies are still owed.',
        'contract_failed_cancelled' => 'The contract was cancelled. The copies are still owed.',
        'contract_failed_other' => 'The contract is gone. The copies are still owed.',
    ],
];
