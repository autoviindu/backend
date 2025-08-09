# Chunked Upload System for Car Management

This system allows uploading large numbers of images and files by breaking them into manageable chunks, preventing server timeouts and payload size issues.

## How It Works

### Frontend (Next.js)
1. **ChunkedUploadService** (`/lib/chunked-upload.ts`)
   - Splits files into chunks of 8 images per batch
   - Uploads each chunk sequentially with 500ms delays
   - Provides real-time progress tracking
   - Handles retries and error recovery

2. **UploadProgressModal** (`/components/admin/UploadProgressModal.tsx`)
   - Shows upload progress with visual indicators
   - Displays current batch, percentage, and file counts
   - Error handling with user-friendly messages

3. **RefactoredNewCarPage** Form Integration
   - Now supports up to 50 images (increased from 10)
   - Automatic chunked upload when submitting
   - Progress tracking throughout the process

### Backend (Laravel)
1. **New API Endpoints**:
   - `POST /api/v1/admin/cars/{id}/images` - Upload car showcase images
   - `POST /api/v1/admin/cars/{id}/content-images` - Upload content section images  
   - `POST /api/v1/admin/cars/{id}/documents` - Upload PDFs and documents

2. **Upload Process**:
   - Step 1: Create car with basic data (no files)
   - Step 2: Upload main images in chunks
   - Step 3: Upload content images by section
   - Step 4: Upload PDFs and documents

## Usage Example

```typescript
const uploadService = new ChunkedUploadService();

const result = await uploadService.createCarWithProgressiveUploads(
  carData,           // Basic car info
  imageFiles,        // Array of image files
  contentImageGroups, // Content section images
  pdfFiles,          // PDF documents
  {
    onProgress: (progress) => {
      console.log(`${progress.completed}/${progress.total} files uploaded`);
    }
  }
);
```

## Configuration

### Chunk Sizes
- **Images**: 8 files per chunk (configurable)
- **PDFs**: 3 files per chunk (smaller for larger files)
- **Delay**: 500ms between chunks to prevent server overload

### File Limits
- **Images**: 10MB per file, up to 50 total
- **Documents**: 50MB per file
- **Total**: No hard limit due to chunked approach

### Server Configuration
The system still includes the previous upload limit increases:
- PHP `upload_max_filesize`: 100M
- PHP `post_max_size`: 100M
- Nginx `client_max_body_size`: 100M

## Benefits

1. **No More 413 Errors**: Files uploaded in small batches
2. **Progress Tracking**: Real-time feedback for users
3. **Better UX**: Visual progress instead of long waits
4. **Scalable**: Can handle 50+ images without issues
5. **Robust**: Built-in error handling and retries
6. **Flexible**: Easy to add new file types

## Error Handling

- **Chunk Failures**: Individual chunks can fail without affecting others
- **Network Issues**: Automatic retry mechanism
- **File Validation**: Server-side validation for each chunk
- **User Feedback**: Clear error messages with actionable advice

## Future Enhancements

- Resume interrupted uploads
- Parallel chunk uploads for faster processing
- Thumbnail generation during upload
- Background upload queue
- Upload progress persistence across page refreshes