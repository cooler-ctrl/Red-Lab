<?php
/**
 * RedLab - Mission and Academy content and progress helpers
 */

function redlabMissionCatalog(): array
{
    return [
        'cloud-security-audit' => [
            'title' => 'Cloud Infrastructure Security Audit',
            'category' => 'Cloud Security',
            'category_slug' => 'cloud-security',
            'difficulty' => 'Intermediate',
            'duration' => '25 min',
            'icon' => 'fas fa-cloud',
            'summary' => 'Review a fictional cloud inventory and identify the controls needed to protect data and identities.',
            'scenario' => 'The fictional company Northstar Market is preparing to launch a new service. A static configuration summary reveals several areas the security team should review before release.',
            'objectives' => [
                'Spot unnecessary data exposure and overly broad permissions.',
                'Connect each finding to its potential impact and a defensive control.',
                'Propose verification steps using only the evidence provided in the scenario.',
            ],
            'evidence' => [
                ['asset' => 'storage-archive-01', 'signal' => 'Access is configured as public.', 'review' => 'Review data classification and restrict access to approved roles.'],
                ['asset' => 'role-app-reader', 'signal' => 'Policy allows actions across all resources (*).', 'review' => 'Apply the principle of least privilege and scope the role by responsibility.'],
                ['asset' => 'audit-events', 'signal' => 'Event logging is disabled.', 'review' => 'Define which events must be logged and who reviews them.'],
            ],
            'steps' => [
                ['id' => 'review-assets', 'title' => 'Review the asset inventory', 'detail' => 'Identify assets that store data or allow administrative access.'],
                ['id' => 'classify-findings', 'title' => 'Classify findings', 'detail' => 'Note whether the evidence involves data exposure, excessive privileges, or missing monitoring.'],
                ['id' => 'recommend-controls', 'title' => 'Recommend protective controls', 'detail' => 'Propose private access, least-privilege roles, and audited logging.'],
                ['id' => 'write-validation', 'title' => 'Write a validation plan', 'detail' => 'Define how the team will confirm the changes in their authorized environment.'],
            ],
        ],
        'network-vulnerability-investigation' => [
            'title' => 'Network Vulnerability Investigation',
            'category' => 'Network Security',
            'category_slug' => 'network-security',
            'difficulty' => 'Intermediate',
            'duration' => '20 min',
            'icon' => 'fas fa-network-wired',
            'summary' => 'Analyze pre-collected evidence from a fictional office network and prioritize recommended security measures.',
            'scenario' => 'The IT team at the fictional company Contoso has provided a static network inventory for review. Your task is to interpret the flagged signals and prepare recommendations for system owners.',
            'objectives' => [
                'Identify configuration weaknesses from the provided evidence.',
                'Assess impact and urgency without running active scans.',
                'Recommend appropriate segmentation, patching, and monitoring.',
            ],
            'evidence' => [
                ['asset' => 'management-zone', 'signal' => 'Management interface is reachable from the user zone.', 'review' => 'Recommend isolating the management zone and restricting access to administrators.'],
                ['asset' => 'file-server-legacy', 'signal' => 'Inventory flags the system as end-of-support.', 'review' => 'Prepare a replacement or risk-mitigation plan with the service owner.'],
                ['asset' => 'network-events', 'signal' => 'Device events are not collected in a central location.', 'review' => 'Define log sources and ownership for periodic review.'],
            ],
            'steps' => [
                ['id' => 'map-assets', 'title' => 'Map evidence to assets', 'detail' => 'Identify which devices or services are described by each signal.'],
                ['id' => 'rank-risk', 'title' => 'Prioritize risks', 'detail' => 'Compare exposure, service criticality, and ease of mitigation.'],
                ['id' => 'plan-remediation', 'title' => 'Draft recommendations', 'detail' => 'Suggest segmentation, patch cycles, and centralized log collection.'],
                ['id' => 'assign-owners', 'title' => 'Assign action owners', 'detail' => 'Link each recommendation to the team responsible for evaluating and approving it.'],
            ],
        ],
        'suspicious-activity-detection' => [
            'title' => 'Suspicious Activity Detection',
            'category' => 'Threat Detection',
            'category_slug' => 'threat-detection',
            'difficulty' => 'Advanced',
            'duration' => '30 min',
            'icon' => 'fas fa-magnifying-glass-chart',
            'summary' => 'Correlate multiple logged events in a fictional scenario and determine what needs further investigation.',
            'scenario' => 'The operations center at the fictional company Redwood is reviewing log lines from a training exercise. These events do not come from real systems and do not represent live activity.',
            'objectives' => [
                'Compare logged events against normal account behavior.',
                'Build a timeline across multiple log sources.',
                'Document safe triage and escalation steps.',
            ],
            'evidence' => [
                ['asset' => 'auth-log · 09:14', 'signal' => 'Multiple failed sign-in attempts for a work account.', 'review' => 'Compare against account history and the user’s regular schedule.'],
                ['asset' => 'auth-log · 09:22', 'signal' => 'Successful sign-in from a previously unseen device.', 'review' => 'Verify with the account owner through an approved organization channel.'],
                ['asset' => 'dns-log · 09:27', 'signal' => 'Spike in DNS queries from the same workstation segment.', 'review' => 'Correlate with proxy logs and scheduled maintenance activity.'],
            ],
            'steps' => [
                ['id' => 'build-timeline', 'title' => 'Build the timeline', 'detail' => 'Order events chronologically and record the source of each entry.'],
                ['id' => 'correlate-events', 'title' => 'Correlate signals', 'detail' => 'Identify which events share the same account, device, or network segment.'],
                ['id' => 'assess-confidence', 'title' => 'Assess confidence', 'detail' => 'Separate recorded facts from hypotheses that require confirmation.'],
                ['id' => 'document-response', 'title' => 'Document the response', 'detail' => 'Write down triage steps and who must be notified according to procedure.'],
            ],
        ],
    ];
}

function redlabAcademyCatalog(): array
{
    return [
        'cybersecurity-fundamentals' => [
            'title' => 'Cybersecurity Fundamentals',
            'category' => 'Security Basics',
            'category_slug' => 'foundations',
            'difficulty' => 'Beginner',
            'duration' => '2 lessons · ~20 min',
            'description' => 'Core concepts of security, risk management, and access control.',
            'lessons' => [
                [
                    'slug' => 'security-triad',
                    'title' => 'Confidentiality, Integrity, and Availability',
                    'objectives' => [
                        'Explain the three goals of the CIA triad.',
                        'Identify the type of impact in a practical example.',
                    ],
                    'sections' => [
                        ['heading' => 'Three complementary goals', 'body' => 'Confidentiality restricts information to authorized individuals. Integrity helps ensure data stays accurate and is not modified without authorization. Availability ensures systems and information are ready whenever authorized users need them.'],
                        ['heading' => 'Using the triad in decisions', 'body' => 'A single control can support more than one goal. Backups support availability, while change controls and backup verification protect integrity. Choosing controls starts with understanding the impact an organization wants to reduce.'],
                    ],
                    'example' => ['title' => 'Example: small clinic', 'body' => 'Patient records must only be visible to authorized staff (confidentiality), remain accurate after updates (integrity), and stay accessible during patient care (availability).'],
                ],
                [
                    'slug' => 'identity-and-risk',
                    'title' => 'Identity, Access, and Risk',
                    'objectives' => [
                        'Define threat, vulnerability, and risk.',
                        'Apply the principle of least privilege to a job role.',
                    ],
                    'sections' => [
                        ['heading' => 'From evidence to risk', 'body' => 'A threat is a potential cause of harm; a vulnerability is a weakness that can be exploited; risk describes the likelihood and impact when they interact. Risk assessment helps teams select proportionate safeguards.'],
                        ['heading' => 'Least privilege', 'body' => 'Every account should have only the permissions required for its duties. Periodic role reviews and removing unused access reduce mistakes and limit the blast radius of a compromised account. Multi-factor authentication adds another barrier to account access.'],
                    ],
                    'example' => ['title' => 'Example: finance team', 'body' => 'An intern preparing reports may have read-only access to the required reports. Payment and administrative permissions remain restricted to designated roles and are reviewed by the system owner.'],
                ],
            ],
        ],
        'network-security-fundamentals' => [
            'title' => 'Network Security Fundamentals',
            'category' => 'Network Security',
            'category_slug' => 'network-security',
            'difficulty' => 'Beginner',
            'duration' => '2 lessons · ~20 min',
            'description' => 'Segmentation, trust boundaries, and secure monitoring of organizational networks.',
            'lessons' => [
                [
                    'slug' => 'network-zones',
                    'title' => 'Network Zones and Segmentation',
                    'objectives' => [
                        'Explain why networks are divided into purpose-specific zones.',
                        'Describe how traffic rules limit movement between zones.',
                    ],
                    'sections' => [
                        ['heading' => 'Trust boundaries', 'body' => 'Segmentation groups devices by function and trust level. Guest Wi-Fi, employee workstations, and management systems typically have different needs. Rules between zones should permit only the communication required by the service.'],
                        ['heading' => 'Isolated administration', 'body' => 'Administrative access can be restricted to a dedicated zone and managed devices. This clarifies who can alter configuration and reduces how many systems are exposed to common mistakes.'],
                    ],
                    'example' => ['title' => 'Example: office with guest Wi-Fi', 'body' => 'Visitors get internet access while the internal work network and management zone remain separated. The team documents which services must cross zones and why.'],
                ],
                [
                    'slug' => 'monitoring-network-traffic',
                    'title' => 'Network Monitoring and Logs',
                    'objectives' => [
                        'Describe how logs support detection and investigation.',
                        'Distinguish an anomaly that needs review from a confirmed incident.',
                    ],
                    'sections' => [
                        ['heading' => 'Establish a baseline', 'body' => 'Knowing normal traffic patterns helps teams spot changes. Authentication, DNS, proxy, and network device logs each offer a different view; synchronized timestamps and clear source tags make correlation far more effective.'],
                        ['heading' => 'From alert to investigation', 'body' => 'An alert is a starting point for review, not standalone proof of an incident. Analysts verify context, preserve evidence following procedure, and escalate once organizational criteria are met.'],
                    ],
                    'example' => ['title' => 'Example: unexpected traffic spike', 'body' => 'If a workstation sends significantly more requests than usual, the team compares endpoint, DNS, and proxy logs, then checks with the owner for planned changes before acting.'],
                ],
            ],
        ],
        'cloud-security-fundamentals' => [
            'title' => 'Cloud Security Fundamentals',
            'category' => 'Cloud Security',
            'category_slug' => 'cloud-security',
            'difficulty' => 'Beginner',
            'duration' => '2 lessons · ~20 min',
            'description' => 'Shared responsibility, identity management, and visibility in cloud environments.',
            'lessons' => [
                [
                    'slug' => 'shared-responsibility',
                    'title' => 'The Shared Responsibility Model',
                    'objectives' => [
                        'Explain why security duties are split between provider and customer.',
                        'Identify controls an organization must configure itself.',
                    ],
                    'sections' => [
                        ['heading' => 'Split depends on the service', 'body' => 'The cloud provider secures the underlying infrastructure. The organization typically remains responsible for accounts, permissions, data, and chosen configurations. The exact boundary varies by service model and should be verified in provider documentation.'],
                        ['heading' => 'Configuration is part of security', 'body' => 'Reviewing identities, storing keys securely, and choosing network exposure are responsibilities the organization must plan for. The service owner and security team should agree on required controls and evidence.'],
                    ],
                    'example' => ['title' => 'Example: hosted application service', 'body' => 'The provider maintains the data center and underlying hardware; the application team manages users, data, and application access settings.'],
                ],
                [
                    'slug' => 'cloud-identity-and-logging',
                    'title' => 'Cloud Identities and Audit Logging',
                    'objectives' => [
                        'Distinguish user roles from service identities.',
                        'Describe how audit logs support reviewing configuration changes.',
                    ],
                    'sections' => [
                        ['heading' => 'Clearly scoped roles', 'body' => 'Access is assigned by responsibility and limited to necessary resources. Service identities should have an owner, documented purpose, and credentials managed under organizational policies.'],
                        ['heading' => 'Audit logs', 'body' => 'Sign-in and change records help answer who changed what and when. Storing them in a managed location with appropriate access boundaries supports both investigations and periodic reviews.'],
                    ],
                    'example' => ['title' => 'Example: pre-release review', 'body' => 'The team inspects the role list and a sample audit report to confirm the service holds only required permissions and that critical changes are logged.'],
                ],
            ],
        ],
    ];
}

function redlabIntroQuiz(): array
{
    return [
        [
            'question' => 'Which CIA triad objective relates directly to accessing a service when needed?',
            'options' => ['a' => 'Confidentiality', 'b' => 'Integrity', 'c' => 'Availability', 'd' => 'Anonymity'],
            'correct' => 'c',
            'explanation' => 'Availability ensures that authorized users can access systems and services whenever they need them.',
        ],
        [
            'question' => 'What does the principle of least privilege require?',
            'options' => ['a' => 'All users receive administrator access', 'b' => 'Each account has only the permissions needed for its task', 'c' => 'Permissions are never reviewed after creation', 'd' => 'A single shared account is used by the entire team'],
            'correct' => 'b',
            'explanation' => 'Least privilege restricts permissions strictly to what is required for the assigned job.',
        ],
        [
            'question' => 'Why do organizations divide networks into zones?',
            'options' => ['a' => 'To eliminate the need for user identities', 'b' => 'To make every device publicly accessible', 'c' => 'To limit communication to necessary traffic flows', 'd' => 'To stop collecting logs'],
            'correct' => 'c',
            'explanation' => 'Segmentation creates trust boundaries and enables tighter control over traffic between device groups.',
        ],
        [
            'question' => 'Which statement about cloud shared responsibility is most accurate?',
            'options' => ['a' => 'Provider and customer split controls depending on the service', 'b' => 'The provider manages every customer account and permission', 'c' => 'The customer manages the physical data center', 'd' => 'Configuration reviews are unnecessary'],
            'correct' => 'a',
            'explanation' => 'Responsibilities are shared, and the exact boundary depends on the type of cloud service used.',
        ],
        [
            'question' => 'What role do audit logs play during a security review?',
            'options' => ['a' => 'They replace all access controls', 'b' => 'They help track who made changes and when', 'c' => 'They guarantee no incident has occurred', 'd' => 'They automatically delete unused accounts'],
            'correct' => 'b',
            'explanation' => 'Logs provide evidence of sign-ins and changes; they support review and investigation but do not replace controls.',
        ],
    ];
}

function redlabCsrfToken(): string
{
    if (empty($_SESSION['redlab_learning_csrf'])) {
        $_SESSION['redlab_learning_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['redlab_learning_csrf'];
}

function redlabValidCsrfToken($submitted): bool
{
    return is_string($submitted)
        && !empty($_SESSION['redlab_learning_csrf'])
        && hash_equals($_SESSION['redlab_learning_csrf'], $submitted);
}

function redlabLoadMissionProgress(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT mission_slug, status, completed_steps FROM mission_progress WHERE user_id = ?');
    $stmt->execute([$userId]);
    $progress = [];

    foreach ($stmt->fetchAll() as $row) {
        $steps = json_decode($row['completed_steps'], true);
        $progress[$row['mission_slug']] = [
            'status' => $row['status'],
            'completed_steps' => is_array($steps) ? $steps : [],
        ];
    }

    return $progress;
}

function redlabSaveMissionProgress(PDO $pdo, int $userId, string $slug, string $status, array $completedSteps): void
{
    $completedStepsJson = json_encode(array_values($completedSteps));
    $completedStepsJson = $completedStepsJson === false ? '[]' : $completedStepsJson;
    $completedAt = $status === 'completed' ? date('Y-m-d H:i:s') : null;

    $check = $pdo->prepare('SELECT 1 FROM mission_progress WHERE user_id = ? AND mission_slug = ?');
    $check->execute([$userId, $slug]);

    if ($check->fetchColumn()) {
        $stmt = $pdo->prepare('UPDATE mission_progress SET status = ?, completed_steps = ?, completed_at = ? WHERE user_id = ? AND mission_slug = ?');
        $stmt->execute([$status, $completedStepsJson, $completedAt, $userId, $slug]);
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO mission_progress (user_id, mission_slug, status, completed_steps, completed_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $slug, $status, $completedStepsJson, $completedAt]);
}

function redlabLoadAcademyProgress(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT course_slug, lesson_slug FROM academy_lesson_progress WHERE user_id = ?');
    $stmt->execute([$userId]);
    $progress = [];

    foreach ($stmt->fetchAll() as $row) {
        $progress[$row['course_slug']][$row['lesson_slug']] = true;
    }

    return $progress;
}

function redlabSetLessonComplete(PDO $pdo, int $userId, string $courseSlug, string $lessonSlug, bool $isComplete): void
{
    if ($isComplete) {
        $stmt = $pdo->prepare('INSERT IGNORE INTO academy_lesson_progress (user_id, course_slug, lesson_slug) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $courseSlug, $lessonSlug]);
        return;
    }

    $stmt = $pdo->prepare('DELETE FROM academy_lesson_progress WHERE user_id = ? AND course_slug = ? AND lesson_slug = ?');
    $stmt->execute([$userId, $courseSlug, $lessonSlug]);
}
