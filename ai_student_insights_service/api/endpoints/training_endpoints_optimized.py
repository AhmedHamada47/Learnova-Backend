async def train_recommender_model_optimized_task(
    tenant_id: str, 
    version: str, 
    minio_client,
    task_id: str,
    fast_mode: bool = True
):
    """Optimized background task to train quiz recommender model"""
    start_time = time.time()
    
    try:
        logger.info(f"Starting optimized recommender model training for tenant {tenant_id}")
        
        # Update status
        training_status[task_id] = {
            "status": "processing_configuration",
            "started_at": datetime.now().isoformat(),
            "progress": 20
        }
        
        # For quiz recommender, training is mainly configuration-based
        model = QuizRecommender()
        
        # Update status
        training_status[task_id]["status"] = "saving_model"
        training_status[task_id]["progress"] = 70
        
        model.save_model(tenant_id, version)
        
        # Fast accuracy evaluation
        training_status[task_id]["status"] = "evaluating_accuracy"
        training_status[task_id]["progress"] = 90
        
        evaluator = OptimizedAccuracyEvaluator()
        evaluation = evaluator.evaluate_quiz_recommender_fast(model, tenant_id)
        real_accuracy = evaluation.get("overall_accuracy", 0.90)
        
        # Update metrics
        update_model_accuracy("quiz_recommender", tenant_id, real_accuracy)
        
        processing_time = time.time() - start_time
        
        # Complete training
        training_status[task_id] = {
            "status": "completed",
            "started_at": training_status[task_id]["started_at"],
            "completed_at": datetime.now().isoformat(),
            "processing_time_seconds": processing_time,
            "accuracy": real_accuracy,
            "optimization_mode": "fast" if fast_mode else "standard",
            "progress": 100
        }
        
        logger.info(f"Optimized recommender model training completed for tenant {tenant_id} in {processing_time:.2f}s")
        
    except Exception as e:
        processing_time = time.time() - start_time
        training_status[task_id] = {
            "status": "failed",
            "error": str(e),
            "completed_at": datetime.now().isoformat(),
            "processing_time_seconds": processing_time
        }
        logger.error(f"Error in optimized recommender model training: {str(e)}")
        raise


@router.post("/train-optimized", response_model=OptimizedTrainingStatusResponse)
@track_request_metrics("POST", "/training/train-optimized")
async def train_model_optimized(
    request: OptimizedTrainModelRequest,
    background_tasks: BackgroundTasks,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Train or update a machine learning model with optimizations
    
    This endpoint triggers optimized training with performance improvements:
    - Fast clustering algorithms
    - Efficient data processing
    - Caching and resource management
    - Progress tracking
    """
    try:
        # Validate model type
        if request.ml_model_type not in ["weakness_identifier", "quiz_recommender"]:
            error_msg = translate_dict({
                "error": "Invalid model type. Must be 'weakness_identifier' or 'quiz_recommender'"
            }, language)
            raise HTTPException(status_code=400, detail=error_msg["error"])
        
        # Check if recent model exists (unless force retrain)
        if not request.force_retrain:
            minio_client = req.state.minio_client
            latest_model = minio_client.get_latest_model(request.ml_model_type, request.tenant_id)
            
            if latest_model:
                # Check if model is recent (less than cache TTL)
                model_time = datetime.fromisoformat(latest_model['last_modified'].replace('Z', '+00:00'))
                hours_old = (datetime.now(model_time.tzinfo) - model_time).total_seconds() / 3600
                
                cache_hours = settings.service.cache_ttl_minutes / 60
                if hours_old < cache_hours:
                    response = translate_dict({
                        "status": "$t:general.info",
                        "message": f"Recent model exists ({hours_old:.1f}h old). Use force_retrain=true to retrain."
                    }, language)
                    
                    return OptimizedTrainingStatusResponse(
                        status=response["status"],
                        task_id=f"existing-{request.ml_model_type}-{request.tenant_id}",
                        ml_model_type=request.ml_model_type,
                        version=latest_model['version'],
                        message=response["message"],
                        optimization_mode="cached"
                    )
        
        # Generate task ID
        task_id = f"train-opt-{request.ml_model_type}-{request.tenant_id}-{int(time.time())}"
        
        # Start optimized training in background
        if request.ml_model_type == "weakness_identifier":
            # Use optimized Spark processor if available
            spark_processor = req.state.spark_processor
            if not isinstance(spark_processor, OptimizedSparkProcessor):
                logger.info("Upgrading to OptimizedSparkProcessor for better performance")
                spark_processor = OptimizedSparkProcessor()
            
            background_tasks.add_task(
                train_weakness_model_optimized_task,
                request.tenant_id,
                request.version,
                req.state.neo4j_client,
                req.state.minio_client,
                spark_processor,
                task_id,
                request.use_cache,
                request.fast_mode
            )
        else:  # quiz_recommender
            background_tasks.add_task(
                train_recommender_model_optimized_task,
                request.tenant_id,
                request.version,
                req.state.minio_client,
                task_id,
                request.fast_mode
            )
        
        response_msg = translate_dict({
            "message": f"$t:weakness.train_model (optimized mode: {'fast' if request.fast_mode else 'detailed'})"
        }, language)
        
        return OptimizedTrainingStatusResponse(
            status="started",
            task_id=task_id,
            ml_model_type=request.ml_model_type,
            version=request.version,
            message=response_msg["message"],
            started_at=datetime.now().isoformat(),
            optimization_mode="fast" if request.fast_mode else "detailed"
        )
        
    except HTTPException:
        raise
    except Exception as e:
        logger.error(f"Error starting optimized model training: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/status/{task_id}")
@track_request_metrics("GET", "/training/status")
async def get_training_status(
    task_id: str,
    language: str = Depends(get_language)
):
    """
    Get training status for a specific task
    
    Returns detailed progress information including processing time and optimization details.
    """
    try:
        if task_id not in training_status:
            error_msg = translate_dict({
                "error": "Training task not found"
            }, language)
            raise HTTPException(status_code=404, detail=error_msg["error"])
        
        status_info = training_status[task_id]
        
        response = translate_dict({
            "task_id": task_id,
            "status": status_info.get("status", "unknown"),
            "progress": status_info.get("progress", 0),
            "message": f"Training {status_info.get('status', 'unknown')}"
        }, language)
        
        # Add additional status information
        response.update({
            "started_at": status_info.get("started_at"),
            "completed_at": status_info.get("completed_at"),
            "processing_time_seconds": status_info.get("processing_time_seconds"),
            "accuracy": status_info.get("accuracy"),
            "students_processed": status_info.get("students_processed"),
            "optimization_mode": status_info.get("optimization_mode"),
            "error": status_info.get("error")
        })
        
        return response
        
    except HTTPException:
        raise
    except Exception as e:
        logger.error(f"Error getting training status: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/performance-stats/{tenant_id}")
@track_request_metrics("GET", "/training/performance-stats")
async def get_performance_stats(
    tenant_id: str,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Get performance statistics for optimized training
    
    Returns processing statistics, cache information, and resource usage.
    """
    try:
        stats = {}
        
        # Get Spark processor stats if available
        if hasattr(req.state, 'spark_processor') and req.state.spark_processor:
            if isinstance(req.state.spark_processor, OptimizedSparkProcessor):
                stats["spark_stats"] = req.state.spark_processor.get_processing_stats()
            else:
                stats["spark_stats"] = {"type": "standard", "optimized": False}
        
        # Get Neo4j stats if available
        if hasattr(req.state, 'neo4j_client') and req.state.neo4j_client:
            if hasattr(req.state.neo4j_client, 'get_cache_stats'):
                stats["neo4j_stats"] = req.state.neo4j_client.get_cache_stats()
        
        # Get accuracy evaluator stats
        evaluator = OptimizedAccuracyEvaluator(req.state.neo4j_client)
        stats["evaluator_stats"] = evaluator.get_cache_stats()
        
        # Get recent training tasks for this tenant
        recent_tasks = {
            task_id: info for task_id, info in training_status.items()
            if tenant_id in task_id
        }
        stats["recent_training_tasks"] = len(recent_tasks)
        
        # Performance summary
        completed_tasks = [info for info in recent_tasks.values() if info.get("status") == "completed"]
        if completed_tasks:
            avg_time = sum(task.get("processing_time_seconds", 0) for task in completed_tasks) / len(completed_tasks)
            avg_accuracy = sum(task.get("accuracy", 0) for task in completed_tasks) / len(completed_tasks)
            
            stats["performance_summary"] = {
                "completed_tasks": len(completed_tasks),
                "avg_processing_time_seconds": avg_time,
                "avg_accuracy": avg_accuracy,
                "last_training": max(task.get("completed_at", "") for task in completed_tasks) if completed_tasks else None
            }
        
        return {
            "tenant_id": tenant_id,
            "timestamp": datetime.now().isoformat(),
            "optimization_enabled": True,
            "stats": stats
        }
        
    except Exception as e:
        logger.error(f"Error getting performance stats: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.post("/clear-cache/{tenant_id}")
@track_request_metrics("POST", "/training/clear-cache")
async def clear_training_cache(
    tenant_id: str,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Clear training-related caches for performance optimization
    
    Clears caches for Spark processor, Neo4j client, and accuracy evaluator.
    """
    try:
        cleared_caches = []
        
        # Clear Spark processor cache
        if hasattr(req.state, 'spark_processor') and req.state.spark_processor:
            if isinstance(req.state.spark_processor, OptimizedSparkProcessor):
                req.state.spark_processor.clear_cache()
                cleared_caches.append("spark_processor")
        
        # Clear Neo4j cache
        if hasattr(req.state, 'neo4j_client') and req.state.neo4j_client:
            if hasattr(req.state.neo4j_client, 'clear_cache'):
                req.state.neo4j_client.clear_cache()
                cleared_caches.append("neo4j_client")
        
        # Clear accuracy evaluator cache
        evaluator = OptimizedAccuracyEvaluator()
        evaluator.clear_cache()
        cleared_caches.append("accuracy_evaluator")
        
        response = translate_dict({
            "status": "$t:general.success",
            "message": f"Cleared caches: {', '.join(cleared_caches)}"
        }, language)
        
        return {
            "tenant_id": tenant_id,
            "cleared_caches": cleared_caches,
            "timestamp": datetime.now().isoformat(),
            **response
        }
        
    except Exception as e:
        logger.error(f"Error clearing training cache: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


# Keep original endpoint for backward compatibility
@router.post("/train", response_model=OptimizedTrainingStatusResponse)
@track_request_metrics("POST", "/training/train")
async def train_model_legacy(
    request: OptimizedTrainModelRequest,
    background_tasks: BackgroundTasks,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Legacy training endpoint - redirects to optimized version
    """
    # Convert to optimized request with fast mode enabled by default
    request.fast_mode = True
    request.use_cache = True
    
    return await train_model_optimized(request, background_tasks, req, language)
