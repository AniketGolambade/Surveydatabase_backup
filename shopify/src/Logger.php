<?php
class Logger {
    private $logFolder;

    public function __construct($logFolder) {
        $this->logFolder = rtrim($logFolder, '/');

        if (!is_dir($this->logFolder)) {
            @mkdir($this->logFolder, 0777, true); // suppress warning if folder exists

        }
    }

    private function getLogFile() {
        $date = date('Y-m-d');
        return $this->logFolder . "/log_$date.txt"; // daily log file
    }

    public function info($message, $context = []) {
        $this->write('INFO', $message, $context);
    }

    public function error($message, $context = []) {
        $this->write('ERROR', $message, $context);
    }

    public function warning($message, $context = []) {
        $this->write('WARNING', $message, $context);
    }

    private function write($level, $message, $context) {
        $logFile = $this->getLogFile();
        $entry = sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            !empty($context) ? json_encode($context) : ''
        );
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}
