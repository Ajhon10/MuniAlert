<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class PolicyController extends Controller
{
    public function index(): array
    {
        return ['version' => config('onboarding.policy_version'), 'operator' => config('onboarding.operator'), 'contact' => config('onboarding.contact'),
            'terms' => [
                'Use MuniAlert to report hazards you observed in good faith. Deliberately fabricated reports, impersonation, harassment and uploading another person’s ID are prohibited. A mistaken good-faith report is not automatically fraud.',
                'Each person must use their own account and accept the current policies. Citizens verify email before reporting or confirming a hazard. Barangay Officials, Municipal Admins and Emergency Responders sign in with authenticator-app 2FA. Government-ID review is optional for all roles and can earn a blue profile badge. Another authorized administrator reviews a staff member’s optional ID. An independent designated municipal operator can also review a Municipal Admin’s ID. Municipal Admin independently verifies incident facts.',
                'Online submissions do not guarantee monitoring, response or dispatch. For immediate danger, contact emergency services through the approved hotline directory; do not put yourself at risk to collect evidence.',
                'Public updates contain separately reviewed information. Private reports are available to the reporter and Municipal Admin. Barangay Officials review incidents within their assigned barangay. Assigned Emergency Responders get verified incident details for the response. Administrators may reject reports or suspend abusive accounts. Contact the operator to request review of an identity decision.',
            ],
            'privacy' => [
                'We process account name, email, hashed password, security/device records, policy acceptance and your submitted reports, photos and location evidence to manage accounts, review hazards and coordinate municipal response. Optional push, location and report emails use your settings and permissions.',
                'With your separate consent, an authorized administrator reviews one Philippine government ID image and its type to compare its name/photo with your account. Keep the name, photograph, issuing authority and document type visible; cover the ID number, QR/barcode, signature, birth date and address. We do not ask for an ID number, selfie, biometrics or access to a government registry. Images are never sent to an AI or ID-verification vendor.',
                'ID images are encrypted in private server storage, available only to authorized administrators during pending review, and deleted immediately after approval/rejection/withdrawal. Pending images expire after seven days and are removed by scheduled cleanup. Backups may retain encrypted copies until the operator’s backup rotation completes. The minimal status, document type, account name, consent version/time and reviewer/time remain while the account exists for verification accountability.',
                'Identity verification is voluntary. Declining, awaiting, failing or withdrawing ID review does not prevent reporting, confirmation or administration when the applicable email, policy and role-security requirements are met. Withdrawal deletes any pending image and removes the profile badge. Contact the operator for requests concerning retained review records.',
                'You and Municipal Admin can access your private evidence and location. Your assigned Barangay Officials and Emergency Responders may access the report, incident evidence and exact incident location as needed for their duties. Their workspaces exclude your account contact fields and original device GPS. Reviewed news may credit your display name when explicitly approved; email/contact details and government IDs are never public. Hosting, configured mail, map and push providers process data needed for their service; incident photos may use configured private R2 storage. ID images stay in the server’s separate private identity storage.',
                'If you allow a community map photo for a report, an administrator can approve a small thumbnail of one incident photo. You can withdraw permission in your report. Verified report stages and separately written community updates are visible on the hazard map and dashboard.',
                'Security-event records are normally retained for 30 days (configurable from one to 90 days) under the configured security retention setting. Account and incident records remain for municipal case handling and applicable record-keeping duties; contact the operator for the applicable schedule, access, correction, objection, deletion or portability requests and complaints. You may also contact the Philippine National Privacy Commission. No automated decision makes the identity approval.',
            ]];
    }
}
