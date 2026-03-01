<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class DataEncryptionService
{
    /**
     * Encrypt sensitive data for display to unauthorized users
     */
    public function encryptValue($value): string
    {
        if (empty($value)) {
            return '';
        }

        try {
            // For different data types, apply different masking strategies
            if ($this->looksLikeEmail($value)) {
                return $this->maskEmail($value);
            }
            
            if ($this->looksLikePhone($value)) {
                return $this->maskPhone($value);
            }
            
            if ($this->looksLikeId($value)) {
                return $this->maskId($value);
            }

             if ($this->isNumeric($value)) {
                return $this->maskNumeric($value);
            }
            
            // For other sensitive data, use generic masking
            return $this->maskGeneric($value);
            
        } catch (\Exception $e) {
            Log::error('Error encrypting value', ['error' => $e->getMessage()]);
            return '***ENCRYPTED***';
        }
    }

    /**
     * Check if value is numeric (salary, money, etc.)
     */
    private function isNumeric($value): bool
    {
        return is_numeric($value) || preg_match('/^\d+\.?\d*$/', $value);
    }
    
    /**
     * Mask numeric values (salary, money, etc.) - Show as stars
     */
    private function maskNumeric($value): string
    {
        return '*****';
    }

    /**
     * Mask email addresses
     */
    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return '***@***.***';
        }
        
        $username = $parts[0];
        $domain = $parts[1];
        
        $maskedUsername = substr($username, 0, 2) . str_repeat('*', max(1, strlen($username) - 2));
        $domainParts = explode('.', $domain);
        $maskedDomain = substr($domainParts[0], 0, 1) . str_repeat('*', max(1, strlen($domainParts[0]) - 1));
        
        if (count($domainParts) > 1) {
            $maskedDomain .= '.' . $domainParts[count($domainParts) - 1];
        }
        
        return $maskedUsername . '@' . $maskedDomain;
    }

    /**
     * Mask phone numbers
     */
    private function maskPhone(string $phone): string
    {
        $cleaned = preg_replace('/[^\d]/', '', $phone);
        if (strlen($cleaned) < 4) {
            return str_repeat('*', strlen($phone));
        }
        
        $visible = substr($cleaned, -3); // Show last 3 digits
        $masked = str_repeat('*', strlen($cleaned) - 3) . $visible;
        
        // Preserve original formatting pattern
        $result = $phone;
        $cleanedIndex = 0;
        $maskedIndex = 0;
        
        for ($i = 0; $i < strlen($phone); $i++) {
            if (is_numeric($phone[$i])) {
                $result[$i] = $masked[$maskedIndex++];
            }
        }
        
        return $result;
    }

    /**
     * Mask ID values
     */
    private function maskId(string $id): string
    {
        if (strlen($id) <= 4) {
            return str_repeat('*', strlen($id));
        }
        
        return substr($id, 0, 2) . str_repeat('*', strlen($id) - 4) . substr($id, -2);
    }

    /**
     * Generic masking for other sensitive data
     */
    private function maskGeneric(string $value): string
    {
        if (strlen($value) <= 6) {
            return str_repeat('*', strlen($value));
        }
        
        return substr($value, 0, 1) . str_repeat('*', strlen($value) - 2) . substr($value, -1);
    }

    /**
     * Check if value looks like an email
     */
    private function looksLikeEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Check if value looks like a phone number
     */
    private function looksLikePhone(string $value): bool
    {
        $cleaned = preg_replace('/[^\d]/', '', $value);
        return strlen($cleaned) >= 7 && strlen($cleaned) <= 15;
    }

    /**
     * Check if value looks like an ID
     */
    private function looksLikeId(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9\-_]+$/', $value) && 
               (strpos(strtolower($value), 'id') !== false || 
                preg_match('/^\d+$/', $value));
    }

    /**
     * Check if user can view restricted data
     */
    public function canViewRestrictedData(): bool
    {
        if (!auth()->check()) {
            return false;
        }

        $originalRole = auth()->user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        
        return in_array($userRole, ['admin', 'data_steward']);
    }
}