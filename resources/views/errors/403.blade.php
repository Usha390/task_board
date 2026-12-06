<x-error-page code="403" title="Access denied"
    :message="isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'You do not have permission to open this page.'" />