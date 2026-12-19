<?php
namespace App\Support;

class FeedbackTypes {
  public const LABELS = [
    'complaint' => 'Complaint', 'praise' => 'Praise', 'feature_request' => 'Feature request',
    'service_enquiry' => 'Service enquiry', 'leave_request' => 'Leave request',
  ];
  public const RESPONSES = [
    'Thank you for sharing your feedback. We will review your suggestion and consider it for a future update if it aligns with our product direction and customer needs.',
    'Thank you for bringing this to our attention. Our support team will review the details and follow up with an update.',
    'Thank you for your kind feedback. We appreciate you taking the time to share your experience.',
    'Thank you for your enquiry. We will review your requirements and follow up with the relevant service information.',
  ];
}
