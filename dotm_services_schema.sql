-- =============================================
-- COMPREHENSIVE DOTM SERVICES DATABASE SCHEMA
-- =============================================

-- Service Categories and Services
CREATE TABLE dotm_service_categories (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE dotm_services (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    category_id BIGINT REFERENCES dotm_service_categories(id),
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    description TEXT,
    detailed_description TEXT,
    required_documents JSON,
    processing_time_days INTEGER,
    government_fee DECIMAL(10,2) DEFAULT 0.00,
    service_fee DECIMAL(10,2) DEFAULT 0.00,
    total_estimated_cost DECIMAL(10,2) DEFAULT 0.00,
    prerequisites TEXT,
    important_notes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    popularity_score INTEGER DEFAULT 0,
    difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    requires_physical_visit BOOLEAN DEFAULT FALSE,
    can_be_expedited BOOLEAN DEFAULT FALSE,
    sort_order INTEGER DEFAULT 0,
    meta_data JSON, -- Additional service-specific data
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Service Requests Management
CREATE TABLE dotm_service_requests (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    request_number VARCHAR(20) UNIQUE NOT NULL, -- DSR-2025-000001
    user_id BIGINT REFERENCES users(id),
    service_id BIGINT REFERENCES dotm_services(id),
    status ENUM('draft', 'submitted', 'under_review', 'documents_required', 'in_progress', 'completed', 'cancelled', 'on_hold') DEFAULT 'draft',
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    
    -- Customer Information
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    customer_email VARCHAR(100),
    customer_address TEXT,
    customer_citizenship VARCHAR(20),
    
    -- Service Specific Data
    service_data JSON, -- Vehicle info, license info, etc.
    submitted_documents JSON, -- Array of document details
    additional_requirements TEXT,
    customer_notes TEXT,
    
    -- Processing Information
    assigned_staff_id BIGINT REFERENCES users(id),
    estimated_completion_date DATE,
    actual_completion_date DATE,
    dotm_office_location VARCHAR(100),
    dotm_application_number VARCHAR(50),
    dotm_tracking_number VARCHAR(50),
    
    -- Financial Information
    estimated_cost DECIMAL(10,2) DEFAULT 0.00,
    final_cost DECIMAL(10,2) DEFAULT 0.00,
    payment_status ENUM('pending', 'partial', 'paid', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    payment_reference VARCHAR(100),
    
    -- Timestamps
    submitted_at TIMESTAMP NULL,
    started_processing_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_request_number (request_number),
    INDEX idx_user_status (user_id, status),
    INDEX idx_status_priority (status, priority),
    INDEX idx_assigned_staff (assigned_staff_id)
);

-- Request Status History
CREATE TABLE dotm_request_status_history (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    request_id BIGINT REFERENCES dotm_service_requests(id) ON DELETE CASCADE,
    from_status VARCHAR(50),
    to_status VARCHAR(50) NOT NULL,
    changed_by BIGINT REFERENCES users(id),
    reason TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_request_id (request_id)
);

-- Document Management
CREATE TABLE dotm_documents (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    request_id BIGINT REFERENCES dotm_service_requests(id) ON DELETE CASCADE,
    document_type VARCHAR(100), -- 'citizenship', 'bluebook', 'license', etc.
    original_filename VARCHAR(255),
    stored_filename VARCHAR(255),
    file_path VARCHAR(500),
    file_size BIGINT,
    mime_type VARCHAR(100),
    is_verified BOOLEAN DEFAULT FALSE,
    verified_by BIGINT REFERENCES users(id),
    verified_at TIMESTAMP NULL,
    verification_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_request_type (request_id, document_type)
);

-- Communication/Messages
CREATE TABLE dotm_request_messages (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    request_id BIGINT REFERENCES dotm_service_requests(id) ON DELETE CASCADE,
    sender_type ENUM('customer', 'staff', 'system') NOT NULL,
    sender_id BIGINT REFERENCES users(id),
    message TEXT NOT NULL,
    message_type ENUM('note', 'status_update', 'document_request', 'query', 'response') DEFAULT 'note',
    is_visible_to_customer BOOLEAN DEFAULT TRUE,
    attachments JSON, -- Array of attached files
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_request_id (request_id),
    INDEX idx_sender (sender_type, sender_id)
);

-- Payment Tracking
CREATE TABLE dotm_payments (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    request_id BIGINT REFERENCES dotm_service_requests(id) ON DELETE CASCADE,
    payment_type ENUM('service_fee', 'government_fee', 'expedite_fee', 'additional_fee') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'NPR',
    payment_method ENUM('cash', 'bank_transfer', 'esewa', 'khalti', 'ime_pay', 'card') NOT NULL,
    payment_reference VARCHAR(100),
    payment_gateway_response JSON,
    status ENUM('pending', 'processing', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_request_payment (request_id, status)
);

-- Staff Management
CREATE TABLE dotm_staff_roles (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    permissions JSON, -- Array of permission strings
    can_assign_requests BOOLEAN DEFAULT FALSE,
    can_approve_payments BOOLEAN DEFAULT FALSE,
    can_modify_services BOOLEAN DEFAULT FALSE,
    max_concurrent_requests INTEGER DEFAULT 10,
    service_category_access JSON, -- Array of accessible category IDs
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE dotm_staff_assignments (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT REFERENCES users(id),
    role_id BIGINT REFERENCES dotm_staff_roles(id),
    is_active BOOLEAN DEFAULT TRUE,
    assigned_by BIGINT REFERENCES users(id),
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deactivated_at TIMESTAMP NULL,
    
    INDEX idx_user_role (user_id, role_id)
);

-- Analytics and Reporting
CREATE TABLE dotm_service_analytics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    date DATE NOT NULL,
    service_id BIGINT REFERENCES dotm_services(id),
    requests_submitted INTEGER DEFAULT 0,
    requests_completed INTEGER DEFAULT 0,
    avg_processing_time_hours DECIMAL(8,2) DEFAULT 0.00,
    total_revenue DECIMAL(12,2) DEFAULT 0.00,
    customer_satisfaction_score DECIMAL(3,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_date_service (date, service_id),
    INDEX idx_date (date),
    INDEX idx_service_id (service_id)
);

-- Notifications
CREATE TABLE dotm_notifications (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT REFERENCES users(id),
    request_id BIGINT REFERENCES dotm_service_requests(id),
    type ENUM('status_update', 'document_required', 'payment_due', 'completed', 'reminder') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    sent_via_email BOOLEAN DEFAULT FALSE,
    sent_via_sms BOOLEAN DEFAULT FALSE,
    email_sent_at TIMESTAMP NULL,
    sms_sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_request_id (request_id)
);

-- Educational Content (Blog/Resources)
CREATE TABLE dotm_content_categories (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE dotm_educational_content (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    category_id BIGINT REFERENCES dotm_content_categories(id),
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    excerpt TEXT,
    content LONGTEXT,
    content_type ENUM('article', 'guide', 'faq', 'video', 'infographic') DEFAULT 'article',
    featured_image VARCHAR(255),
    video_url VARCHAR(255),
    estimated_read_time INTEGER, -- in minutes
    difficulty_level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    tags JSON, -- Array of tag strings
    related_services JSON, -- Array of related service IDs
    author_id BIGINT REFERENCES users(id),
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    published_at TIMESTAMP NULL,
    view_count BIGINT DEFAULT 0,
    like_count BIGINT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    seo_title VARCHAR(200),
    seo_description VARCHAR(300),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_category_status (category_id, status),
    INDEX idx_slug (slug),
    INDEX idx_published (published_at, status)
);

-- FAQ System
CREATE TABLE dotm_faqs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    service_id BIGINT REFERENCES dotm_services(id),
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    sort_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    view_count BIGINT DEFAULT 0,
    helpful_count BIGINT DEFAULT 0,
    not_helpful_count BIGINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_service_id (service_id),
    INDEX idx_active (is_active)
);

-- System Configuration
CREATE TABLE dotm_system_settings (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE, -- Can be accessed by frontend
    category VARCHAR(50) DEFAULT 'general',
    updated_by BIGINT REFERENCES users(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_category (category),
    INDEX idx_public (is_public)
);

-- Feedback and Reviews
CREATE TABLE dotm_service_feedback (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    request_id BIGINT REFERENCES dotm_service_requests(id) ON DELETE CASCADE,
    user_id BIGINT REFERENCES users(id),
    rating INTEGER CHECK (rating >= 1 AND rating <= 5),
    feedback_text TEXT,
    service_quality_rating INTEGER CHECK (service_quality_rating >= 1 AND service_quality_rating <= 5),
    staff_behavior_rating INTEGER CHECK (staff_behavior_rating >= 1 AND staff_behavior_rating <= 5),
    processing_speed_rating INTEGER CHECK (processing_speed_rating >= 1 AND processing_speed_rating <= 5),
    would_recommend BOOLEAN,
    suggestions_for_improvement TEXT,
    is_anonymous BOOLEAN DEFAULT FALSE,
    is_published BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_request_id (request_id),
    INDEX idx_rating (rating),
    INDEX idx_published (is_published)
);

-- Insert Default Service Categories
INSERT INTO dotm_service_categories (name, slug, description, icon, sort_order) VALUES
('Vehicle Registration', 'vehicle-registration', 'All vehicle registration related services', 'car', 1),
('Licensing Services', 'licensing-services', 'Driving license and professional license services', 'id-card', 2),
('Documentation & Compliance', 'documentation-compliance', 'Legal documents and compliance services', 'file-text', 3),
('Value-Added Services', 'value-added-services', 'Premium and additional services', 'star', 4),
('Business Services', 'business-services', 'Commercial and bulk services', 'briefcase', 5);

-- Insert Default System Settings
INSERT INTO dotm_system_settings (setting_key, setting_value, setting_type, description, category) VALUES
('site_name', 'DOTM Services Platform', 'string', 'Website name', 'general'),
('max_file_upload_size', '10485760', 'number', 'Maximum file upload size in bytes (10MB)', 'uploads'),
('allowed_file_types', '["jpg","jpeg","png","pdf","doc","docx"]', 'json', 'Allowed file types for uploads', 'uploads'),
('default_processing_time', '7', 'number', 'Default processing time in days', 'services'),
('enable_sms_notifications', 'true', 'boolean', 'Enable SMS notifications', 'notifications'),
('enable_email_notifications', 'true', 'boolean', 'Enable email notifications', 'notifications'),
('maintenance_mode', 'false', 'boolean', 'Enable maintenance mode', 'system'),
('customer_support_phone', '+977-1-XXXXXXX', 'string', 'Customer support phone number', 'contact'),
('customer_support_email', 'support@dotmservices.com', 'string', 'Customer support email', 'contact');